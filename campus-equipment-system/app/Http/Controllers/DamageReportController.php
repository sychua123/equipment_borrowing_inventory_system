<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class DamageReportController extends Controller
{
    /**
     * Display all damage reports.
     */
    public function index(): View
    {
        $damageReports = DamageReport::with([
            'equipment',
            'reportedBy',
        ])
            ->orderByDesc('report_date')
            ->paginate(10);

        return view('damage-reports.index', compact('damageReports'));
    }

    /**
     * Show the form for creating a damage report.
     */
    public function create(): View
    {
        $equipment = Equipment::query()
            ->orderBy('equipment_name')
            ->get(['id', 'asset_tag', 'equipment_name']);

        return view('damage-reports.create', compact('equipment'));
    }

    /**
     * Store a manually created damage report.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'equipment_id' => [
                'required',
                'integer',
                'exists:equipment,id',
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
        ]);

        $evidencePath = null;

        try {
            // Store the uploaded image in Laravel public storage.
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
            // Remove the uploaded image if saving the report fails.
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

        // Prevent replacing an existing evidence image.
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
            // Save the new evidence image.
            $evidencePath = $request->file('evidence')
                ->store('damage-reports', 'public');

            // Update the existing damage report.
            $damageReport->evidence_url = $evidencePath;
            $damageReport->save();

            return redirect()
                ->route('damage-reports.show', $damageReport)
                ->with('success', 'Evidence image uploaded successfully.');

        } catch (Throwable $exception) {
            // Remove the uploaded image if updating the report fails.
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
