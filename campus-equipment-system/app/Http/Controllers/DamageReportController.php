<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class DamageReportController extends Controller
{
    /**
     * Display all damage reports with search, filters and sorting.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', DamageReport::class);

        $query = DamageReport::with([
            'equipment',
            'reportedBy',
        ]);

        // Search by report ID, equipment, asset tag,
        // description or reported-by name.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {

                $q->where('public_id', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('equipment', function ($equipmentQuery) use ($search) {
                        $equipmentQuery
                            ->where('equipment_name', 'like', "%{$search}%")
                            ->orWhere('asset_tag', 'like', "%{$search}%");
                    })
                    ->orWhereHas('reportedBy', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by incident type.
        if (in_array($request->incident_type, [
            'minor_damage',
            'major_damage',
            'lost',
        ], true)) {
            $query->where('incident_type', $request->incident_type);
        }

        // Filter by report status.
        if (in_array($request->status, [
            'reported',
            'under_assessment',
            'assessed',
            'resolved',
            'closed',
        ], true)) {
            $query->where('status', $request->status);
        }

        // Allowed sorting columns.
        $allowedSorts = [
            'id',
            'equipment',
            'incident_type',
            'reported_by',
            'report_date',
            'status',
        ];

        $sort = $request->query('sort', 'report_date');

        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'report_date';
        }

        $direction = $request->query('direction', 'desc');

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        // Apply sorting.
        switch ($sort) {
            case 'id':
                $query->orderBy('id', $direction);
                break;

            case 'equipment':
                $query->orderBy(
                    DB::table('equipment')
                        ->select('equipment_name')
                        ->whereColumn('equipment.id', 'damage_reports.equipment_id')
                        ->limit(1),
                    $direction
                );
                break;

            case 'incident_type':
                $query->orderBy('incident_type', $direction);
                break;

            case 'reported_by':
                $query->orderBy(
                    DB::table('users')
                        ->select('name')
                        ->whereColumn('users.id', 'damage_reports.reported_by')
                        ->limit(1),
                    $direction
                );
                break;

            case 'status':
                $query->orderBy('status', $direction);
                break;

            case 'report_date':
            default:
                $query->orderBy('report_date', $direction);
                break;
        }

        // Keep pagination at 10 reports per page.
        $damageReports = $query
            ->paginate(10)
            ->appends($request->query());

        return view('damage-reports.index', compact(
            'damageReports',
            'sort',
            'direction'
        ));
    }

    /**
     * Show the form for creating a damage report.
     */
    public function create(): View
    {
        $this->authorize('create', DamageReport::class);

        $equipment = Equipment::query()
            ->where('status', 'available')
            ->orderBy('equipment_name')
            ->get(['id', 'asset_tag', 'equipment_name']);

        return view('damage-reports.create', compact('equipment'));
    }

    /**
     * Store a manually created damage report.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', DamageReport::class);

        $validated = $request->validate([
            'equipment_id' => [
                'required',
                'integer',
                Rule::exists('equipment', 'id')
                    ->where('status', 'available'),
            ],
            'incident_type' => [
                'required',
                'in:minor_damage,major_damage,lost',
            ],
            'description' => [
                'required',
                'string',
                'max:5000',
            ],
            'evidence' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ], [
            'equipment_id.exists' =>
                'Only available equipment can be selected.',
        ]);

        $evidencePath = null;

        try {
            if ($request->hasFile('evidence')) {
                $evidencePath = $request->file('evidence')
                    ->store('damage-reports', 'public');
            }

            $damageReport = DamageReport::create([
                'equipment_id' => $validated['equipment_id'],
                'reported_by' => $request->user()->id,
                'incident_type' => $validated['incident_type'],
                'description' => $validated['description'],
                'evidence_url' => $evidencePath,
                'report_date' => now(),
                'status' => 'reported',
            ]);

            return redirect()
                ->route('damage-reports.show', $damageReport)
                ->with('success', 'Damage report created successfully.');

        } catch (Throwable $exception) {
            if ($evidencePath !== null) {
                Storage::disk('public')->delete($evidencePath);
            }

            throw $exception;
        }
    }

    /**
     * Upload evidence for an existing damage report.
     */
    public function uploadEvidence(
        Request $request,
        DamageReport $damageReport
    ): RedirectResponse {

        $this->authorize('uploadEvidence', $damageReport);

        if ($damageReport->evidence_url) {
            return redirect()
                ->route('damage-reports.show', $damageReport)
                ->with('error', 'This damage report already has an evidence image.');
        }

        $validated = $request->validate([
            'evidence' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $evidencePath = null;

        try {
            $evidencePath = $request->file('evidence')
                ->store('damage-reports', 'public');

            $damageReport->evidence_url = $evidencePath;
            $damageReport->save();

            return redirect()
                ->route('damage-reports.show', $damageReport)
                ->with('success', 'Evidence image uploaded successfully.');

        } catch (Throwable $exception) {
            if ($evidencePath !== null) {
                Storage::disk('public')->delete($evidencePath);
            }

            throw $exception;
        }
    }

    /**
     * Display a specific damage report.
     */
    public function show(DamageReport $damageReport): View
    {
        $this->authorize('view', $damageReport);

        $damageReport->load([
            'equipment',
            'reportedBy',
            'assessedBy',
            'maintenanceRecords',
        ]);

        $evidenceUrl = $damageReport->evidence_url
            ? Storage::disk('public')->url($damageReport->evidence_url)
            : null;

        return view('damage-reports.show', compact(
            'damageReport',
            'evidenceUrl'
        ));
    }
}
