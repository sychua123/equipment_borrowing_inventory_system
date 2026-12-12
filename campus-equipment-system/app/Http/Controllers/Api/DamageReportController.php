<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BorrowingItem;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\User;
use App\Support\Ifa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Throwable;

class DamageReportController extends Controller
{
    /**
     * Receive a damage report from Module 2.
     *
     * POST /api/m3/damage-reports
     */
    public function store(Request $request): JsonResponse
    {
        $requestId = $request->input('requestID');

        // Validate the incoming REST API request.
        $validator = Validator::make($request->all(), [
            'requestID' => ['required', 'string', 'uuid'],
            'timeStamp' => ['required', 'date'],
            'data' => ['required', 'array'],
            'data.equipmentID' => [
                'required',
                'integer',
                'exists:equipment,id',
            ],
            'data.borrowingItemID' => [
                'required',
                'integer',
                'exists:borrowing_items,id',
            ],
            'data.reportedBy' => [
                'required',
                'integer',
                'exists:users,id',
            ],
            'data.incidentType' => [
                'required',
                'string',
                'in:minor_damage,major_damage',
            ],
            'data.description' => [
                'required',
                'string',
                'max:5000',
            ],
            'data.evidenceUrl' => [
                'nullable',
                'url',
                'max:1000',
            ],
        ]);

        if ($validator->fails()) {
            return Ifa::fail(
                $requestId,
                'Invalid damage report request.',
                422,
                $validator->errors()->toArray()
            );
        }

        try {
            $data = $request->input('data');

            // Verify that the borrowing item belongs to the equipment.
            $borrowingItem = BorrowingItem::query()
                ->findOrFail($data['borrowingItemID']);

            if ((int) $borrowingItem->equipment_id !== (int) $data['equipmentID']) {
                return Ifa::fail(
                    $requestId,
                    'The borrowing item does not belong to the specified equipment.',
                    422
                );
            }

            // Prevent duplicate damage reports for the same borrowing item.
            // Repeated requests return the existing report instead.
            $existingReport = DamageReport::query()
                ->where('borrowing_item_id', $borrowingItem->id)
                ->first();

            if ($existingReport) {
                return Ifa::success($requestId, [
                    'reportID' => $existingReport->public_id,
                    'equipmentID' => $existingReport->equipment_id,
                    'borrowingItemID' => $existingReport->borrowing_item_id,
                    'incidentType' => $existingReport->incident_type,
                    'status' => $existingReport->status,
                    'message' => 'An existing damage report was returned.',
                ]);
            }

            $damageReport = DB::transaction(function () use ($data) {
                return DamageReport::query()->create([
                    'equipment_id' => $data['equipmentID'],
                    'reported_by' => $data['reportedBy'],
                    'borrowing_item_id' => $data['borrowingItemID'],
                    'incident_type' => $data['incidentType'],
                    'description' => $data['description'],
                    'evidence_url' => $data['evidenceUrl'] ?? null,
                    'report_date' => now(),
                    'status' => 'reported',
                ]);
            });

            // Reload the record to retrieve the public ID generated
            // by the MySQL database trigger.
            $damageReport->refresh();

            return Ifa::success($requestId, [
                'reportID' => $damageReport->public_id,
                'equipmentID' => $damageReport->equipment_id,
                'borrowingItemID' => $damageReport->borrowing_item_id,
                'incidentType' => $damageReport->incident_type,
                'status' => $damageReport->status,
                'message' => 'Damage report created successfully.',
            ]);

        
            } catch (QueryException $exception) {
                // Handle concurrent duplicate damage report requests.
                $isDuplicateBorrowingItem = (
                    $exception->errorInfo[1] ?? null
                ) === 1062
                    && str_contains(
                        $exception->getMessage(),
                        'uq_damage_reports_borrowing_item'
                    );

                if ($isDuplicateBorrowingItem) {
                    $existingReport = DamageReport::query()
                        ->where(
                            'borrowing_item_id',
                            $request->input('data.borrowingItemID')
                        )
                        ->first();

                    if ($existingReport) {
                        return Ifa::success($requestId, [
                            'reportID' => $existingReport->public_id,
                            'equipmentID' => $existingReport->equipment_id,
                            'borrowingItemID' => $existingReport->borrowing_item_id,
                            'incidentType' => $existingReport->incident_type,
                            'status' => $existingReport->status,
                            'message' => 'An existing damage report was returned.',
                        ]);
                    }
                }

                Log::error('Module 3 damage report database error.', [
                    'requestID' => $requestId,
                    'exception' => $exception->getMessage(),
                ]);

                return Ifa::error($requestId);

            } catch (Throwable $exception) {
                Log::error('Module 3 damage report creation failed.', [
                    'requestID' => $requestId,
                    'exception' => $exception->getMessage(),
                ]);

                return Ifa::error($requestId);
            }
    }
}
