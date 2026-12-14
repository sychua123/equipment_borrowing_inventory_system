<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Services\Maintenance\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class MaintenanceRecordController extends Controller
{
    /**
     * Display all maintenance records with search, filters and sorting.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', MaintenanceRecord::class);

        $allowedSorts = [
            'equipment_name',
            'maintenance_type',
            'scheduled_date',
            'status',
        ];

        $sort = $request->query('sort', 'created_at');
        $direction = $request->query('direction', 'desc');

        if (!in_array($sort, array_merge($allowedSorts, ['created_at']), true)) {
            $sort = 'created_at';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $query = MaintenanceRecord::with([
            'equipment',
            'damageReport',
            'requestedBy',
            'maintenanceSchedule',
        ]);

        // Search by record ID, equipment name, asset tag or description.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('public_id', 'like', "%{$search}%")
                    ->orWhere('maintenance_description', 'like', "%{$search}%")
                    ->orWhereHas('equipment', function ($equipmentQuery) use ($search) {
                        $equipmentQuery
                            ->where('equipment_name', 'like', "%{$search}%")
                            ->orWhere('asset_tag', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by maintenance type.
        if (in_array($request->query('type'), ['preventive', 'corrective'], true)) {
            $query->where('maintenance_type', $request->query('type'));
        }

        // Filter by maintenance status.
        $allowedStatuses = [
            'reported',
            'in_repair',
            'repaired',
            'cannot_repair',
            'cancelled',
        ];

        if (in_array($request->query('status'), $allowedStatuses, true)) {
            $query->where('status', $request->query('status'));
        }

        // Sort by equipment name using a join.
        if ($sort === 'equipment_name') {
            $query->leftJoin(
                'equipment',
                'maintenance_records.equipment_id',
                '=',
                'equipment.id'
            )
                ->select('maintenance_records.*')
                ->orderBy('equipment.equipment_name', $direction);
        } else {
            $query->orderBy($sort, $direction);
        }

        $maintenanceRecords = $query
            ->paginate(10)
            ->withQueryString();

        return view('maintenance-records.index', compact(
            'maintenanceRecords',
            'sort',
            'direction'
        ));
    }

    /**
     * Show the form for creating a maintenance record.
     */
    public function create()
    {
        $this->authorize('create', MaintenanceRecord::class);

        // Retrieve equipment that is currently available.
        $equipment = Equipment::query()
            ->where('status', 'available')
            ->orderBy('equipment_name')
            ->get(['id', 'asset_tag', 'equipment_name']);

        // Retrieve active schedules belonging to available equipment.
        $maintenanceSchedules = MaintenanceSchedule::with('equipment')
            ->where('status', 'active')
            ->whereHas('equipment', function ($query) {
                $query->where('status', 'available');
            })
            ->orderBy('schedule_name')
            ->get();

        // Retrieve damage reports that are not related to lost equipment
        // and whose associated equipment is currently available.
        $damageReports = DamageReport::with('equipment')
            ->where('incident_type', '!=', 'lost')
            ->whereHas('equipment', function ($query) {
                $query->where('status', 'available');
            })
            ->orderByDesc('report_date')
            ->get();

        return view('maintenance-records.create', compact(
            'equipment',
            'maintenanceSchedules',
            'damageReports'
        ));
    }

    /**
     * Store a new maintenance record.
     */
    public function store(Request $request)
    {
        $this->authorize('create', MaintenanceRecord::class);

        $validated = $request->validate([
            'equipment_id' => [
                'required',
                'integer',
                Rule::exists('equipment', 'id')
                    ->where('status', 'available'),
            ],
            'maintenance_type' => [
                'required',
                'in:preventive,corrective',
            ],
            'damage_report_id' => [
                'nullable',
                'integer',
                'exists:damage_reports,id',
            ],
            'maintenance_schedule_id' => [
                'nullable',
                'integer',
                'exists:maintenance_schedules,id',
            ],
            'maintenance_description' => [
                'required',
                'string',
                'max:5000',
            ],
            'scheduled_date' => [
                'nullable',
                'date',
            ],
        ], [
            'equipment_id.exists' =>
                'Only available equipment can be selected.',
        ]);

        if ($validated['maintenance_type'] === 'preventive') {
            if (empty($validated['maintenance_schedule_id'])) {
                throw ValidationException::withMessages([
                    'maintenance_schedule_id' =>
                        'Please select an active maintenance schedule.',
                ]);
            }

            $schedule = MaintenanceSchedule::query()
                ->where('id', $validated['maintenance_schedule_id'])
                ->where('status', 'active')
                ->whereHas('equipment', function ($query) {
                    $query->where('status', 'available');
                })
                ->first();

            if (!$schedule) {
                throw ValidationException::withMessages([
                    'maintenance_schedule_id' =>
                        'The selected maintenance schedule is not active or its equipment is not available.',
                ]);
            }

            if (
                (int) $schedule->equipment_id
                !== (int) $validated['equipment_id']
            ) {
                throw ValidationException::withMessages([
                    'maintenance_schedule_id' =>
                        'The selected schedule does not belong to this equipment.',
                ]);
            }
        }

        if (!empty($validated['damage_report_id'])) {
            $damageReport = DamageReport::with('equipment')
                ->findOrFail($validated['damage_report_id']);

            if (
                (int) $damageReport->equipment_id
                !== (int) $validated['equipment_id']
            ) {
                throw ValidationException::withMessages([
                    'damage_report_id' =>
                        'The selected damage report does not belong to this equipment.',
                ]);
            }

            if ($damageReport->incident_type === 'lost') {
                throw ValidationException::withMessages([
                    'damage_report_id' =>
                        'Lost equipment cannot be assigned to a repair process.',
                ]);
            }

            if (
                !$damageReport->equipment
                || $damageReport->equipment->status !== 'available'
            ) {
                throw ValidationException::withMessages([
                    'damage_report_id' =>
                        'The equipment linked to this damage report is not available.',
                ]);
            }
        }

        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $validated['equipment_id'],
            'damage_report_id' => $validated['damage_report_id'] ?? null,
            'maintenance_schedule_id' =>
                $validated['maintenance_schedule_id'] ?? null,
            'requested_by' => Auth::id(),
            'assigned_to' => null,
            'maintenance_type' => $validated['maintenance_type'],
            'maintenance_description' =>
                $validated['maintenance_description'],
            'scheduled_date' => $validated['scheduled_date'] ?? null,
            'status' => 'reported',
        ]);

        return redirect()
            ->route('maintenance-records.show', $maintenanceRecord)
            ->with('success', 'Maintenance record created successfully.');
    }

    /**
     * Display one maintenance record.
     */
    public function show(MaintenanceRecord $maintenanceRecord)
    {
        $this->authorize('view', $maintenanceRecord);

        $maintenanceRecord->load([
            'equipment',
            'damageReport',
            'requestedBy',
            'assignedTo',
            'maintenanceSchedule',
            'repairRecords',
        ]);

        return view('maintenance-records.show', compact(
            'maintenanceRecord'
        ));
    }

    /**
     * Start a reported maintenance process.
     */
    public function start(
        MaintenanceRecord $maintenanceRecord,
        MaintenanceService $maintenanceService
    ) {
        $this->authorize('start', $maintenanceRecord);

        try {
            $maintenanceService->startMaintenance($maintenanceRecord);

        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());

        } catch (RuntimeException $exception) {
            return back()->with(
                'error',
                'The maintenance record may have been started, '
                . 'but the equipment status could not be synchronized '
                . 'with Module 1. Please retry synchronization. '
                . $exception->getMessage()
            );
        }

        return redirect()
            ->route('maintenance-records.show', $maintenanceRecord)
            ->with(
                'success',
                'Maintenance has been started and equipment status synchronized.'
            );
    }

    /**
     * Complete a maintenance process using the Template Method.
     */
    public function complete(
        Request $request,
        MaintenanceRecord $maintenanceRecord,
        MaintenanceService $maintenanceService
    ) {
        $this->authorize('complete', $maintenanceRecord);

        if ($maintenanceRecord->maintenance_type === 'preventive') {
            $validated = $request->validate([
                'inspection_result' => [
                    'required',
                    'string',
                    'max:5000',
                ],
                'remarks' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);

            $details = [
                'inspection_result' => $validated['inspection_result'],
                'remarks' => $validated['remarks'] ?? null,
            ];
        } else {
            $validated = $request->validate([
                'repair_description' => [
                    'required',
                    'string',
                    'max:5000',
                ],
                'repair_cost' => [
                    'required',
                    'numeric',
                    'min:0',
                ],
                'repair_outcome' => [
                    'required',
                    'in:successful,unsuccessful',
                ],
                'remarks' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]);

            $details = [
                'repair_description' => $validated['repair_description'],
                'repair_cost' => $validated['repair_cost'],
                'repair_outcome' => $validated['repair_outcome'],
                'remarks' => $validated['remarks'] ?? null,
            ];
        }

        try {
            $maintenanceService->executeMaintenance(
                $maintenanceRecord,
                $details,
                Auth::id()
            );

        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());

        } catch (RuntimeException $exception) {
            return back()->with(
                'error',
                'The maintenance record may have been completed, '
                . 'but the equipment status could not be synchronized '
                . 'with Module 1. Please retry synchronization. '
                . $exception->getMessage()
            );
        }

        return redirect()
            ->route('maintenance-records.show', $maintenanceRecord)
            ->with(
                'success',
                'Maintenance completed and equipment status synchronized successfully.'
            );
    }

    /**
     * Retry synchronization with Module 1.
     *
     * This does not execute the maintenance process again.
     */
    public function retrySync(
        MaintenanceRecord $maintenanceRecord,
        MaintenanceService $maintenanceService
    ) {
        $this->authorize('retrySync', $maintenanceRecord);

        if (!in_array(
            $maintenanceRecord->equipment_sync_status,
            ['failed', 'pending'],
            true
        )) {
            return back()->with(
                'error',
                'This maintenance record does not require synchronization retry.'
            );
        }

        try {
            $maintenanceService->retryEquipmentStatusSync(
                $maintenanceRecord
            );

        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());

        } catch (RuntimeException $exception) {
            return back()->with(
                'error',
                'Equipment status synchronization failed again. '
                . $exception->getMessage()
            );
        }

        return redirect()
            ->route('maintenance-records.show', $maintenanceRecord)
            ->with(
                'success',
                'Equipment status successfully synchronized with Module 1.'
            );
    }

    /**
     * Retry damage fine synchronization with Module 2.
     *
     * This does not execute corrective maintenance again.
     */
    public function retryDamageFineSync(
        MaintenanceRecord $maintenanceRecord,
        MaintenanceService $maintenanceService
    ) {
        $this->authorize('retryDamageFineSync', $maintenanceRecord);

        if (!in_array(
            $maintenanceRecord->damage_fine_sync_status,
            ['failed', 'pending'],
            true
        )) {
            return back()->with(
                'error',
                'This maintenance record does not require damage fine synchronization retry.'
            );
        }

        try {
            $maintenanceService->retryDamageFineSync(
                $maintenanceRecord
            );

        } catch (InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());

        } catch (RuntimeException $exception) {
            return back()->with(
                'error',
                'Damage fine synchronization with Module 2 failed again. '
                . $exception->getMessage()
            );
        }

        return redirect()
            ->route('maintenance-records.show', $maintenanceRecord)
            ->with(
                'success',
                'Damage fine successfully synchronized with Module 2.'
            );
    }
}
