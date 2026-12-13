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
     * Display all maintenance schedules with search, filters and sorting.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', MaintenanceSchedule::class);

        $allowedSorts = [
            'schedule_name',
            'equipment_name',
            'interval_months',
            'next_maintenance_date',
            'status',
        ];

        $sort = $request->query('sort', 'next_maintenance_date');
        $direction = $request->query('direction', 'asc');

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'next_maintenance_date';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $query = MaintenanceSchedule::with([
            'equipment',
            'createdBy',
        ]);

        // Search by schedule name, equipment name or asset tag.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('schedule_name', 'like', "%{$search}%")
                    ->orWhereHas('equipment', function ($equipmentQuery) use ($search) {
                        $equipmentQuery
                            ->where('equipment_name', 'like', "%{$search}%")
                            ->orWhere('asset_tag', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by schedule status.
        if (in_array($request->query('status'), ['active', 'inactive'], true)) {
            $query->where('status', $request->query('status'));
        }

        // Sort by equipment name.
        if ($sort === 'equipment_name') {
            $query->leftJoin(
                'equipment',
                'maintenance_schedules.equipment_id',
                '=',
                'equipment.id'
            )
                ->select('maintenance_schedules.*')
                ->orderBy('equipment.equipment_name', $direction);
        } else {
            $query->orderBy($sort, $direction);
        }

        $maintenanceSchedules = $query
            ->paginate(10)
            ->withQueryString();

        return view('maintenance-schedules.index', compact(
            'maintenanceSchedules',
            'sort',
            'direction'
        ));
    }

    /**
     * Display upcoming and overdue maintenance schedules.
     */
    public function upcoming()
    {
        $this->authorize('viewAny', MaintenanceSchedule::class);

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
        $this->authorize('create', MaintenanceSchedule::class);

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
        $this->authorize('create', MaintenanceSchedule::class);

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
        $this->authorize('view', $maintenanceSchedule);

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
        $this->authorize('update', $maintenanceSchedule);

        $equipment = Equipment::query()
            ->where('status', 'available')
            ->orWhere('id', $maintenanceSchedule->equipment_id)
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
        $this->authorize('update', $maintenanceSchedule);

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
        $this->authorize('updateStatus', $maintenanceSchedule);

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
