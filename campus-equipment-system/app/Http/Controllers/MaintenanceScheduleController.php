<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\MaintenanceSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MaintenanceScheduleController extends Controller
{
    /**
     * Display all maintenance schedules.
     */
    public function index()
    {
        $maintenanceSchedules = MaintenanceSchedule::with([
            'equipment',
            'createdBy',
        ])
            ->orderBy('next_maintenance_date')
            ->paginate(10);

        return view('maintenance-schedules.index', compact(
            'maintenanceSchedules'
        ));
    }

    /**
     * Display upcoming and overdue maintenance schedules.
     */
    public function upcoming()
    {
        $today = today();
        $deadline = today()->addDays(30);

        $maintenanceSchedules = MaintenanceSchedule::with([
            'equipment',
            'createdBy',
        ])
            ->where('status', 'active')
            ->whereDate('next_maintenance_date', '<=', $deadline)
            ->orderBy('next_maintenance_date')
            ->get();

        $overdueSchedules = $maintenanceSchedules
            ->filter(fn ($schedule) =>
                $schedule->next_maintenance_date->lt($today)
            )
            ->values();

        $dueSoonSchedules = $maintenanceSchedules
            ->filter(fn ($schedule) =>
                $schedule->next_maintenance_date->greaterThanOrEqualTo($today)
            )
            ->values();

        return view('maintenance-schedules.upcoming', compact(
            'overdueSchedules',
            'dueSoonSchedules'
        ));
    }

    /**
     * Display the form for creating a schedule.
     */
    public function create()
    {
        $equipment = Equipment::query()
            ->where('status', 'available')
            ->orderBy('equipment_name')
            ->get(['id', 'asset_tag', 'equipment_name']);

        return view('maintenance-schedules.create', compact('equipment'));
    }

    /**
     * Store a new maintenance schedule.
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
            'schedule_name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'interval_months' => [
                'required',
                'integer',
                'min:1',
                'max:120',
            ],
            'last_maintenance_date' => [
                'nullable',
                'date',
            ],
            'next_maintenance_date' => [
                'required',
                'date',
            ],
        ], [
            'equipment_id.exists' =>
                'Only available equipment can be selected.',
        ]);

        $schedule = MaintenanceSchedule::create([
            'equipment_id' => $validated['equipment_id'],
            'created_by' => Auth::id(),
            'schedule_name' => $validated['schedule_name'],
            'description' => $validated['description'] ?? null,
            'interval_months' => $validated['interval_months'],
            'last_maintenance_date' =>
                $validated['last_maintenance_date'] ?? null,
            'next_maintenance_date' =>
                $validated['next_maintenance_date'],
            'status' => 'active',
        ]);

        return redirect()
            ->route('maintenance-schedules.show', $schedule)
            ->with('success', 'Maintenance schedule created successfully.');
    }

    /**
     * Display one maintenance schedule.
     */
    public function show(MaintenanceSchedule $maintenanceSchedule)
    {
        $maintenanceSchedule->load([
            'equipment',
            'createdBy',
            'maintenanceRecords',
        ]);

        return view('maintenance-schedules.show', compact(
            'maintenanceSchedule'
        ));
    }

    /**
     * Display the form for editing a schedule.
     */
    public function edit(MaintenanceSchedule $maintenanceSchedule)
    {
        $equipment = Equipment::query()
            ->where('status', 'available')
            ->orderBy('equipment_name')
            ->get(['id', 'asset_tag', 'equipment_name']);

        return view('maintenance-schedules.edit', compact(
            'maintenanceSchedule',
            'equipment'
        ));
    }

    /**
     * Update an existing maintenance schedule.
     */
    public function update(
        Request $request,
        MaintenanceSchedule $maintenanceSchedule
    ) {
        $validated = $request->validate([
            'equipment_id' => [
                'required',
                'integer',
                Rule::exists('equipment', 'id')
                    ->where('status', 'available'),
            ],
            'schedule_name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],
            'interval_months' => [
                'required',
                'integer',
                'min:1',
                'max:120',
            ],
            'last_maintenance_date' => [
                'nullable',
                'date',
            ],
            'next_maintenance_date' => [
                'required',
                'date',
            ],
        ], [
            'equipment_id.exists' =>
                'Only available equipment can be selected.',
        ]);

        $maintenanceSchedule->update($validated);

        return redirect()
            ->route('maintenance-schedules.show', $maintenanceSchedule)
            ->with('success', 'Maintenance schedule updated successfully.');
    }

    /**
     * Activate or deactivate a maintenance schedule.
     */
    public function updateStatus(
        Request $request,
        MaintenanceSchedule $maintenanceSchedule
    ) {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['active', 'inactive']),
            ],
        ]);

        $maintenanceSchedule->update([
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('maintenance-schedules.show', $maintenanceSchedule)
            ->with(
                'success',
                'Maintenance schedule status updated successfully.'
            );
    }
}
