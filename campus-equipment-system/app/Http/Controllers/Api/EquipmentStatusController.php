<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Support\Ifa;
use App\Services\Inventory\EquipmentStatusService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class EquipmentStatusController extends Controller
{
    public function update(
        Request $request,
        int $equipmentId,
        EquipmentStatusService $equipmentStatusService
    ): JsonResponse {

        $requestId = $request->input('requestID');

        $validator = Validator::make($request->all(), [
            'requestID' => ['required', 'string', 'uuid'],
            'timeStamp' => ['required', 'date'],
            'data' => ['required', 'array'],
            'data.status' => [
                'required',
                'string',
                'in:borrowed,under_maintenance,available,retired',
            ],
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
            $newStatus = $request->input('data.status');
            $remarks = $request->input('data.remarks');

            $currentEquipment = Equipment::query()
                ->findOrFail($equipmentId);

            $previousStatus = $currentEquipment->status;

            // Avoid unnecessary updates and duplicate observer notifications.
            if (
                    $previousStatus === $newStatus
                    && $newStatus !== 'borrowed'
                ) {
                return Ifa::success($requestId, [
                    'equipmentID' => $currentEquipment->id,
                    'assetTag' => $currentEquipment->asset_tag,
                    'equipmentName' => $currentEquipment->equipment_name,
                    'previousStatus' => $previousStatus,
                    'currentStatus' => $currentEquipment->status,
                    'updatedAt' => $currentEquipment->updated_at?->format('Y-m-d H:i:s'),
                    'message' => 'Equipment already has the requested status.',
                ]);
            }

            // Dispatch the requested status change to the appropriate service method.
            $equipment = match ($newStatus) {
                'borrowed' => $equipmentStatusService->markAsBorrowed(
                    $equipmentId,
                    null,
                    $remarks
                ),

                'under_maintenance' => $equipmentStatusService->markAsUnderMaintenance(
                    $equipmentId,
                    null,
                    $remarks
                ),

                'available' => $equipmentStatusService->markAsAvailable(
                    $equipmentId,
                    null,
                    $remarks
                ),

                'retired' => $equipmentStatusService->markAsRetired(
                    $equipmentId,
                    null,
                    $remarks
                ),
            };

            return Ifa::success($requestId, [
                'equipmentID' => $equipment->id,
                'assetTag' => $equipment->asset_tag,
                'equipmentName' => $equipment->equipment_name,
                'previousStatus' => $previousStatus,
                'currentStatus' => $equipment->status,
                'updatedAt' => $equipment->updated_at?->format('Y-m-d H:i:s'),
            ]);

        } catch (ModelNotFoundException $exception) {
            return Ifa::fail(
                $requestId,
                'Equipment record not found.',
                404
            );

        } catch (DomainException $exception) {
            $currentStatus = Equipment::query()
                ->whereKey($equipmentId)
                ->value('status');

            return Ifa::fail(
                $requestId,
                $exception->getMessage(),
                409,
                [
                    'currentStatus' => [
                        $currentStatus ?? 'unknown',
                    ],
                ]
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
