<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Support\Ifa;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class EquipmentListController extends Controller
{
    /**
     * Retrieve equipment records for Module 2.
     */
    public function index(): JsonResponse
    {
        try {
            $equipment = Equipment::query()
                ->with(['category', 'location'])
                ->orderBy('equipment_name')
                ->get()
                ->map(function (Equipment $item) {
                    return [
                        'equipmentID' => $item->id,
                        'name' => $item->equipment_name,
                        'assetTag' => $item->asset_tag,
                        'category' => $item->category?->category_name ?? 'N/A',
                        'location' => $item->location?->location_name ?? 'N/A',
                        'status' => $item->status,
                    ];
                })
                ->values()
                ->all();

            return response()->json([
                'status' => 'S',
                'message' => 'Equipment records retrieved successfully.',
                'data' => $equipment,
            ]);

        } catch (Throwable $e) {
            Log::error(
                'Module 1 equipment list API failed: '.$e->getMessage()
            );

            return response()->json([
                'status' => 'F',
                'message' => 'Unable to retrieve equipment records.',
                'data' => [],
            ], 500);
        }
    }
}
