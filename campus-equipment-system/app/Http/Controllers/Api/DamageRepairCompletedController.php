<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BorrowingItem;
use App\Models\DamageReport;
use App\Services\FineManagementService;
use App\Support\Ifa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class DamageRepairCompletedController extends Controller
{
    /**
     * Receive completed repair information from Module 3
     * and generate the corresponding damage fine.
     *
     * POST /api/m2/damage-repair-completed
     */
    public function store(
        Request $request,
        FineManagementService $fineManagementService
    ): JsonResponse {

        $requestId = $request->input('requestID');

        $validator = Validator::make($request->all(), [
            'requestID' => ['required', 'string', 'uuid'],
            'timeStamp' => ['required', 'date'],
            'data' => ['required', 'array'],
            'data.borrowingItemID' => [
                'required',
                'integer',
                'exists:borrowing_items,id',
            ],
            'data.damageReportID' => [
                'required',
                'integer',
                'exists:damage_reports,id',
            ],
            'data.repairCost' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'data.repairOutcome' => [
                'required',
                'string',
                'in:successful,unsuccessful',
            ],
        ]);

        if ($validator->fails()) {
            return Ifa::fail(
                $requestId,
                'Invalid completed repair request.',
                422,
                $validator->errors()->toArray()
            );
        }

        try {
            $data = $request->input('data');

            $result = DB::transaction(function () use (
                $data,
                $fineManagementService
            ) {

                // Lock the borrowing item.
                $borrowingItem = BorrowingItem::query()
                    ->lockForUpdate()
                    ->findOrFail($data['borrowingItemID']);

                // Find the damage report belonging to this borrowing item.
                $damageReport = DamageReport::query()
                    ->where('id', $data['damageReportID'])
                    ->where(
                        'borrowing_item_id',
                        $borrowingItem->id
                    )
                    ->lockForUpdate()
                    ->first();

                if (! $damageReport) {
                    throw new \InvalidArgumentException(
                        'The damage report does not belong to this borrowing item.'
                    );
                }

                // Only actual equipment damage can generate a damage fine.
                if (! in_array($damageReport->incident_type, [
                    'minor_damage',
                    'major_damage',
                ], true)) {
                    throw new \InvalidArgumentException(
                        'This damage report is not eligible for a damage fine.'
                    );
                }

                // Verify that the report and borrowing item refer
                // to the same equipment.
                if (
                    (int) $damageReport->equipment_id
                    !== (int) $borrowingItem->equipment_id
                ) {
                    throw new \InvalidArgumentException(
                        'The damage report equipment does not match the borrowing item.'
                    );
                }

                // Save the repair cost as the damage assessment amount.
                $damageReport->assessment_amount = $data['repairCost'];
                $damageReport->status = 'assessed';
                $damageReport->assessed_at = now();
                $damageReport->save();

                // Reuse Module 2's existing fine calculation service.
                $fine = $fineManagementService->updateDamageFine(
                    $borrowingItem->fresh()
                );

                return [
                    'borrowingItemID' => $borrowingItem->id,
                    'damageReportID' => $damageReport->id,
                    'fineID' => $fine?->public_id,
                    'fineAmount' => $fine
                        ? (float) $fine->fine_amount
                        : 0.00,
                    'repairOutcome' => $data['repairOutcome'],
                    'message' => $fine
                        ? 'Damage fine generated successfully.'
                        : 'Repair cost is zero. No damage fine was generated.',
                ];
            });

            return Ifa::success($requestId, $result);

        } catch (\InvalidArgumentException $exception) {
            return Ifa::fail(
                $requestId,
                $exception->getMessage(),
                422
            );

        } catch (Throwable $exception) {
            Log::error('Module 2 damage fine update failed.', [
                'requestID' => $requestId,
                'exception' => $exception->getMessage(),
            ]);

            return Ifa::error($requestId);
        }
    }
}
