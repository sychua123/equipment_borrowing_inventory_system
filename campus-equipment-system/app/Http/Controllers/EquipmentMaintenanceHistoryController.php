<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;

class EquipmentMaintenanceHistoryController extends Controller
{
    /**
     * Display the maintenance history of one equipment item.
     */
    public function show(Equipment $equipment)
    {
        $equipment->load([
            'category',
            'location',
        ]);

        $maintenanceRecords = $equipment->maintenanceRecords()
            ->with([
                'requestedBy',
                'assignedTo',
                'damageReport',
                'maintenanceSchedule',
                'repairRecords.performedBy',
            ])
            ->orderByRaw('COALESCE(completion_date, start_date, created_at) DESC')
            ->get();

        $totalRepairCost = $maintenanceRecords
            ->flatMap(fn ($record) => $record->repairRecords)
            ->sum(fn ($repair) => (float) $repair->repair_cost);

        $completedCount = $maintenanceRecords
            ->whereIn('status', ['repaired', 'cannot_repair'])
            ->count();

        $inProgressCount = $maintenanceRecords
            ->where('status', 'in_repair')
            ->count();

        return view('maintenance-history.show', compact(
            'equipment',
            'maintenanceRecords',
            'totalRepairCost',
            'completedCount',
            'inProgressCount'
        ));
    }
}
