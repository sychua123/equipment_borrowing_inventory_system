<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\EquipmentController;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Module 1 web service (provider). Follows the team Interface Agreement (IFA):
 * X-API-KEY header, requestID + timeStamp in every request, and
 * {status: S|F|E, requestID, timeStamp, data | message} in every response.
 */
class Module1ApiController extends Controller
{
    // GET /api/m1/equipment[?status=...]
    public function index(Request $request): JsonResponse
    {
        return $this->handle($request, function () use ($request) {
            $query = Equipment::with(['category', 'location'])->orderBy('id');

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            return $query->get()->map(fn (Equipment $e) => $this->row($e))->all();
        }, [
            'status' => ['nullable', Rule::in(EquipmentController::STATUSES)],
        ]);
    }

    // GET /api/m1/equipment/{id}
    public function show(Request $request, int $id): JsonResponse
    {
        return $this->handle($request, function () use ($id) {
            $equipment = Equipment::with(['category', 'location'])->find($id);

            return $equipment ? $this->row($equipment) : null;
        });
    }

    // POST /api/m1/equipment/{id}/status  (used by Borrowing and Maintenance modules)
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        return $this->handle($request, function () use ($request, $id) {
            $equipment = Equipment::find($id);

            if (! $equipment) {
                return null;
            }

            $oldStatus = $equipment->status;

            // The only way to change a status: the observers are notified here.
            $equipment->changeStatus(
                $request->input('status'),
                (int) $request->input('changedBy'),
                $request->input('remarks')
            );

            return [
                'equipmentID' => $equipment->id,
                'oldStatus' => $oldStatus,
                'newStatus' => $equipment->status,
            ];
        }, [
            'status' => ['required', Rule::in(EquipmentController::STATUSES)],
            'changedBy' => ['required', 'integer', 'exists:users,id'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
    }

    // GET /api/m1/stock-summary
    public function stockSummary(Request $request): JsonResponse
    {
        return $this->handle($request, function () {
            $rows = [];

            foreach (Equipment::with('category')->get() as $equipment) {
                $name = $equipment->category?->category_name ?? 'Uncategorised';

                $rows[$name] ??= [
                    'category' => $name,
                    'total' => 0,
                    'available' => 0,
                    'borrowed' => 0,
                    'underMaintenance' => 0,
                    'lost' => 0,
                    'retired' => 0,
                ];

                $rows[$name]['total']++;

                $key = $equipment->status === 'under_maintenance' ? 'underMaintenance' : $equipment->status;

                if (isset($rows[$name][$key])) {
                    $rows[$name][$key]++;
                }
            }

            ksort($rows);

            return array_values($rows);
        });
    }

    /**
     * Common IFA handling: API key, requestID + timeStamp, then the real work.
     * $work returns the "data" array, or null when the equipment does not exist.
     */
    private function handle(Request $request, callable $work, array $rules = []): JsonResponse
    {
        $requestId = mb_substr((string) $request->input('requestID', ''), 0, 64);

        // 1. Authentication: shared API key (constant-time comparison)
        $expected = (string) config('module4.api_key');
        $given = (string) $request->header('X-API-KEY', '');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return $this->fail($requestId, 'Invalid or missing API key.', 401);
        }

        // 2. IFA fields and the endpoint's own rules
        $validator = Validator::make($request->all(), [
            'requestID' => ['required', 'string', 'max:64'],
            'timeStamp' => ['required', 'date_format:Y-m-d H:i:s'],
        ] + $rules);

        if ($validator->fails()) {
            return $this->fail($requestId, $validator->errors()->first(), 422);
        }

        // 3. The real work
        try {
            $data = $work();
        } catch (Throwable $e) {
            report($e);

            return $this->fail($requestId, 'Server error.', 500, 'E');
        }

        if ($data === null) {
            return $this->fail($requestId, 'Equipment not found.', 404);
        }

        return response()->json([
            'status' => 'S',
            'requestID' => $requestId,
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => $data,
        ]);
    }

    private function fail(string $requestId, string $message, int $httpStatus, string $status = 'F'): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'requestID' => $requestId,
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'message' => $message,
        ], $httpStatus);
    }

    private function row(Equipment $equipment): array
    {
        return [
            'equipmentID' => $equipment->id,
            'assetTag' => $equipment->asset_tag,
            'name' => $equipment->equipment_name,
            'category' => $equipment->category?->category_name,
            'location' => $equipment->location?->location_name,
            'status' => $equipment->status,
        ];
    }
}