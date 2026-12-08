<?php

namespace App\Services\Borrowing;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowingRequestService
{
    private const BORROWING_RULES = [
        'student' => [
            'max_items' => 3,
            'max_days' => 7,
        ],
        'staff' => [
            'max_items' => 5,
            'max_days' => 14,
        ],
    ];

    public function __construct(
        private BorrowableEquipmentService $equipmentService
    ) {
    }

    /**
     * Create a new borrowing request.
     */
    public function createRequest(
        User $user,
        array $data
    ): BorrowingRequest {

        // 1. Verify the user's account.
        if ($user->account_status !== 'active') {
            throw ValidationException::withMessages([
                'account' => 'Your account is not active. You cannot submit borrowing requests.',
            ]);
        }

        // 2. Retrieve borrowing limits using the authenticated user's role.
        $role = $user->role;

        if (! isset(self::BORROWING_RULES[$role])) {
            throw ValidationException::withMessages([
                'account' => 'Your account is not permitted to submit borrowing requests.',
            ]);
        }

        $rules = self::BORROWING_RULES[$role];

        // 3. Validate equipment selections.
        $rawEquipmentIds = $data['equipment_ids'] ?? null;

        if (! is_array($rawEquipmentIds) || count($rawEquipmentIds) === 0) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'Please select at least one equipment item.',
            ]);
        }

        $equipmentIds = [];

        foreach ($rawEquipmentIds as $id) {
            if (
                ! (is_int($id) || (is_string($id) && ctype_digit($id))) ||
                (int) $id < 1
            ) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Invalid equipment selection.',
                ]);
            }

            $equipmentIds[] = (int) $id;
        }

        // Prevent duplicate equipment selections.
        if (count($equipmentIds) !== count(array_unique($equipmentIds))) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'You cannot select the same equipment more than once.',
            ]);
        }

        // Enforce the maximum number of items.
        if (count($equipmentIds) > $rules['max_items']) {
            throw ValidationException::withMessages([
                'equipment_ids' => "You can only borrow a maximum of {$rules['max_items']} items.",
            ]);
        }

        // 4. Validate borrowing dates.
        if (
            empty($data['requested_borrow_date']) ||
            empty($data['expected_return_date'])
        ) {
            throw ValidationException::withMessages([
                'requested_borrow_date' => 'Both borrowing dates are required.',
            ]);
        }

        try {
            $requestedBorrowDate = Carbon::parse(
                $data['requested_borrow_date']
            )->startOfDay();

            $expectedReturnDate = Carbon::parse(
                $data['expected_return_date']
            )->startOfDay();
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'requested_borrow_date' => 'Please provide valid borrowing dates.',
            ]);
        }

        if ($requestedBorrowDate->lt(Carbon::today())) {
            throw ValidationException::withMessages([
                'requested_borrow_date' => 'The requested borrowing date cannot be in the past.',
            ]);
        }

        if ($expectedReturnDate->lt($requestedBorrowDate)) {
            throw ValidationException::withMessages([
                'expected_return_date' => 'The expected return date must not be earlier than the borrowing date.',
            ]);
        }

        $borrowingDays = $requestedBorrowDate->diffInDays(
            $expectedReturnDate
        );

        if ($borrowingDays > $rules['max_days']) {
            throw ValidationException::withMessages([
                'expected_return_date' => "Your role allows a maximum borrowing period of {$rules['max_days']} days.",
            ]);
        }

        // 5. Verify availability directly through Module 1.
        $availability = $this->equipmentService
            ->availableEquipmentForSubmission();

        if (! $availability->ok) {
            throw ValidationException::withMessages([
                'equipment_ids' => $availability->notice()
                    ?? 'Equipment availability cannot be verified. Please try again.',
            ]);
        }

        $availableIds = array_map(
            fn (array $item) => (int) ($item['equipmentID'] ?? 0),
            $availability->data
        );

        $unavailableIds = array_diff(
            $equipmentIds,
            $availableIds
        );

        if (! empty($unavailableIds)) {
            throw ValidationException::withMessages([
                'equipment_ids' => 'Some selected equipment is no longer available. Please refresh the equipment list.',
            ]);
        }

        // 6. Create the request and its items transactionally.
        return DB::transaction(function () use (
            $user,
            $data,
            $equipmentIds,
            $requestedBorrowDate,
            $expectedReturnDate
        ) {

            // Lock equipment rows in a consistent order.
            $existingEquipmentIds = Equipment::query()
                ->whereIn('id', $equipmentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // Ensure every API equipment ID exists locally for the foreign key.
            if (
                count($existingEquipmentIds) !== count($equipmentIds) ||
                ! empty(array_diff($equipmentIds, $existingEquipmentIds))
            ) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Some equipment records could not be found. Please refresh and try again.',
                ]);
            }

            // Check for existing active borrowing conflicts.
            $hasConflict = BorrowingItem::query()
                ->whereIn('equipment_id', $equipmentIds)
                ->where(function ($query) use (
                    $requestedBorrowDate,
                    $expectedReturnDate
                ) {
                    // Equipment issued but not yet returned.
                    $query->where(function ($issuedQuery) {
                        $issuedQuery
                            ->whereIn('status', ['issued', 'overdue'])
                            ->whereNull('actual_return_date');
                    })

                    // Pending or approved requests with overlapping dates.
                    ->orWhere(function ($reservedQuery) use (
                        $requestedBorrowDate,
                        $expectedReturnDate
                    ) {
                        $reservedQuery
                            ->whereIn('status', ['pending', 'approved'])
                            ->whereHas(
                                'borrowingRequest',
                                function ($requestQuery) use (
                                    $expectedReturnDate
                                ) {
                                    $requestQuery
                                    ->whereIn('status', ['pending', 'approved'])
                                    ->whereDate(
                                        'requested_borrow_date',
                                        '<=',
                                        $expectedReturnDate->toDateString()
                                    );
                                }
                            )
                            ->whereDate(
                                'expected_return_date',
                                '>=',
                                $requestedBorrowDate->toDateString()
                            );
                    });
                })
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Some selected equipment already has an active or overlapping borrowing request.',
                ]);
            }

            // Create the parent borrowing request.
            $request = BorrowingRequest::create([
                'user_id' => $user->id,
                'request_date' => now(),
                'requested_borrow_date' => $requestedBorrowDate->toDateString(),
                'status' => 'pending',
                'remarks' => $data['remarks'] ?? null,
            ]);

            // Create one pending borrowing item for each selected equipment.
            foreach ($equipmentIds as $equipmentId) {
                $request->borrowingItems()->create([
                    'equipment_id' => $equipmentId,
                    'borrow_date' => null,
                    'expected_return_date' => $expectedReturnDate->toDateTimeString(),
                    'actual_return_date' => null,
                    'status' => 'pending',
                    'remarks' => null,
                ]);
            }

            return $request->load([
                'user',
                'borrowingItems.equipment',
            ]);

        }, 3);
    }
}
