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

                // Find and lock the damage report belonging
                // to this borrowing item.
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

                $incomingRepairCost = round(
                    (float) $data['repairCost'],
                    2
                );

                /*
                 * Check whether a repair cost has already been finalized.
                 */
                if ($damageReport->assessment_amount !== null) {

                    $existingRepairCost = round(
                        (float) $damageReport->assessment_amount,
                        2
                    );

                    // Reject a different repair cost.
                    if ($existingRepairCost !== $incomingRepairCost) {
                        return [
                            'conflict' => true,
                            'existingRepairCost' => $existingRepairCost,
                            'incomingRepairCost' => $incomingRepairCost,
                        ];
                    }

                    /*
                     * Same repair cost:
                     * Treat this as a repeated callback.
                     *
                     * Do not overwrite the assessment amount,
                     * assessed_at, or damage report status.
                     */
                } else {

                    // First completed repair: finalize the cost.
                    $damageReport->assessment_amount = $incomingRepairCost;
                    $damageReport->status = 'assessed';
                    $damageReport->assessed_at = now();
                    $damageReport->save();
                }

                // Reuse Module 2's existing fine calculation service.
                $fine = $fineManagementService->updateDamageFine(
                    $borrowingItem->fresh()
                );

                return [
                    'conflict' => false,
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

            // Return HTTP 409 when someone attempts to change
            // an already finalized repair cost.
            if ($result['conflict']) {
                return Ifa::fail(
                    $requestId,
                    'The repair cost has already been finalized. '
                    . 'The existing repair cost is RM'
                    . number_format($result['existingRepairCost'], 2)
                    . '. A different repair cost cannot be submitted.',
                    409
                );
            }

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
