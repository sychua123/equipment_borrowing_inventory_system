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
     * Display all maintenance records.
     */
    public function index()
    {
        $maintenanceRecords = MaintenanceRecord::with([
            'equipment',
            'damageReport',
            'requestedBy',
            'maintenanceSchedule',
        ])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('maintenance-records.index', compact(
            'maintenanceRecords'
        ));
    }

    /**
     * Display the form for creating a maintenance record.
     */
    public function create()
    {
        // Only available equipment can be selected.
        $equipment = Equipment::query()
            ->where('status', 'available')
            ->orderBy('equipment_name')
            ->get(['id', 'asset_tag', 'equipment_name']);

        // Only show damage reports belonging to available equipment.
        $damageReports = DamageReport::with('equipment')
            ->whereIn('incident_type', ['minor_damage', 'major_damage'])
            ->whereNotIn('status', ['closed'])
            ->whereHas('equipment', function ($query) {
                $query->where('status', 'available');
            })
            ->orderByDesc('report_date')
            ->get();

        // Only show active schedules belonging to available equipment.
        $maintenanceSchedules = MaintenanceSchedule::with('equipment')
            ->where('status', 'active')
            ->whereHas('equipment', function ($query) {
                $query->where('status', 'available');
            })
            ->orderBy('next_maintenance_date')
            ->get();

        return view('maintenance-records.create', compact(
            'equipment',
            'damageReports',
            'maintenanceSchedules'
        ));
    }

    /**
     * Store a new maintenance record.
     */
    public function store(Request $request)
    {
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
