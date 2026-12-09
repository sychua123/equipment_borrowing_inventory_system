<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Ifa;
use App\Services\Inventory\EquipmentStatusService;
use DomainException;
use App\Models\Equipment;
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
            $equipment = $equipmentStatusService->markAsBorrowed(
                $equipmentId
            );

            return Ifa::success($requestId, [
                'equipmentID' => $equipment->id,
                'assetTag' => $equipment->asset_tag,
                'equipmentName' => $equipment->equipment_name,
                'previousStatus' => 'available',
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
