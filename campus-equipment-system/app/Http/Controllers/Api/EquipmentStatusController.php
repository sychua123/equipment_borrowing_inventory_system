<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Support\Ifa;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class EquipmentStatusController extends Controller
{
    /**
     * Update equipment status for inter-module communication.
     *
     * Module 1 API:
     * PATCH /api/m1/equipment/{equipmentId}/status
     */
    public function update(Request $request, int $equipmentId): JsonResponse
    {
        $requestId = $request->input('requestID');

        $validator = Validator::make($request->all(), [
            'requestID' => ['required', 'string', 'uuid'],
            'timeStamp' => ['required', 'date'],
            'data' => ['required', 'array'],
            'data.status' => ['required', 'string', 'in:borrowed'],
            'data.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return Ifa::fail(
                $requestId,
                'Invalid equipment status update request.',
                422,
                $validator->errors()->toArray()
            );
        }

        try {
            return DB::transaction(function () use ($equipmentId, $requestId) {
                $equipment = Equipment::query()
                    ->lockForUpdate()
                    ->findOrFail($equipmentId);

                if ($equipment->status !== 'available') {
                    return Ifa::fail(
                        $requestId,
                        'Equipment cannot be issued because it is not currently available.',
                        409,
                        [
                            'currentStatus' => [
                                $equipment->status,
                            ],
                        ]
                    );
                }

                $previousStatus = $equipment->status;

                $equipment->status = 'borrowed';
                $equipment->save();

                return Ifa::success($requestId, [
                    'equipmentID' => $equipment->id,
                    'assetTag' => $equipment->asset_tag,
                    'equipmentName' => $equipment->equipment_name,
                    'previousStatus' => $previousStatus,
                    'currentStatus' => $equipment->status,
                    'updatedAt' => $equipment->updated_at?->format('Y-m-d H:i:s'),
                ]);
            });
        } catch (ModelNotFoundException $exception) {
            return Ifa::fail(
                $requestId,
                'Equipment record not found.',
                404
            );
        } catch (Throwable $exception) {
            Log::error('Module 1 equipment status update failed.', [
                'requestID' => $requestId,
                'equipmentID' => $equipmentId,
                'exception' => $exception->getMessage(),
            ]);

            return Ifa::error($requestId);
        }
    }
}
