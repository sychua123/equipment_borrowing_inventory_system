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

        // Module 1 returns only equipment currently marked as available.
        $availableIds = array_map(
            fn (array $item) => (int) ($item['equipmentID'] ?? 0),
            $availability->data
        );

        // 6. Create the request and its items transactionally.
        return DB::transaction(function () use (
            $user,
            $data,
            $equipmentIds,
            $availableIds,
            $requestedBorrowDate,
            $expectedReturnDate
        ) {

            // Lock equipment rows in a consistent order.
            $equipmentRecords = Equipment::query()
                ->whereIn('id', $equipmentIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Ensure every API equipment ID exists locally for the foreign key.
            if (
                $equipmentRecords->count() !== count($equipmentIds)
            ) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Some equipment records could not be found. Please refresh and try again.',
                ]);
            }

            // Retrieve all relevant active borrowing conflicts.
            $conflictingItems = BorrowingItem::query()
                ->with('borrowingRequest')
                ->whereIn('equipment_id', $equipmentIds)
                ->where(function ($query) use (
                    $requestedBorrowDate,
                    $expectedReturnDate
                ) {

                    // Equipment already issued and not yet returned.
                    $query->where(function ($issuedQuery) {
                        $issuedQuery
                            ->whereIn('status', ['issued', 'overdue'])
                            ->whereNull('actual_return_date');
                    })

                    // Pending or approved reservations with overlapping dates.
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
                                        ->whereIn(
                                            'status',
                                            ['pending', 'approved', 'partially_approved']
                                        )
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
                ->get()
                ->groupBy('equipment_id');

            // Identify each selected equipment item that cannot be borrowed.
            $unavailableReasons = [];

            foreach ($equipmentIds as $equipmentId) {

                $equipment = $equipmentRecords->get($equipmentId);

                $itemConflicts = $conflictingItems->get(
                    $equipmentId,
                    collect()
                );

                $equipmentName = $equipment->equipment_name;
                $assetTag = $equipment->asset_tag;

                $equipmentLabel = "{$equipmentName} ({$assetTag})";

                // Check the actual inventory status first.
                if ($equipment->status !== 'available') {

                    $reason = match ($equipment->status) {
                        'borrowed' => 'Currently borrowed and not yet returned.',
                        'under_maintenance' => 'Currently under maintenance.',
                        'lost' => 'Reported lost and cannot be borrowed.',
                        'retired', 'disposed' => 'This equipment is no longer available for borrowing.',
                        default => 'This equipment is currently unavailable.',
                    };

                    // Use the active issuance record if available.
                    if ($equipment->status === 'borrowed') {
                        $issuedConflict = $itemConflicts->first(
                            fn ($item) => in_array(
                                $item->status,
                                ['issued', 'overdue'],
                                true
                            ) && $item->actual_return_date === null
                        );

                        if ($issuedConflict) {
                            $reason = 'Currently issued and not yet returned.';
                        }
                    }

                    $unavailableReasons[] = "{$equipmentLabel}: {$reason}";

                    continue;
                }

                // Check whether Module 1 confirms this equipment is available.
                if (! in_array($equipmentId, $availableIds, true)) {
                    $unavailableReasons[] =
                        "{$equipmentLabel}: Inventory could not confirm its availability. Please refresh and try again.";

                    continue;
                }

                // Check for an existing issued or overdue borrowing item.
                $issuedConflict = $itemConflicts->first(
                    fn ($item) => in_array(
                        $item->status,
                        ['issued', 'overdue'],
                        true
                    ) && $item->actual_return_date === null
                );

                if ($issuedConflict) {
                    $unavailableReasons[] =
                        "{$equipmentLabel}: Currently issued and not yet returned.";

                    continue;
                }

                // Check for an overlapping pending or approved reservation.
                $reservationConflict = $itemConflicts->first(
                    fn ($item) => in_array(
                        $item->status,
                        ['pending', 'approved'],
                        true
                    )
                );

                if ($reservationConflict) {

                    $existingRequest = $reservationConflict->borrowingRequest;

                    $reservationStart = Carbon::parse(
                        $existingRequest->requested_borrow_date
                    )->format('d M Y');

                    $reservationEnd = Carbon::parse(
                        $reservationConflict->expected_return_date
                    )->format('d M Y');

                    $unavailableReasons[] =
                        "{$equipmentLabel}: Reserved for another borrowing request from {$reservationStart} to {$reservationEnd}.";
                }
            }

            // Return all identified equipment conflicts together.
            if (! empty($unavailableReasons)) {

                $message = "The following equipment cannot be requested:\n- "
                    . implode("\n- ", $unavailableReasons);

                throw ValidationException::withMessages([
                    'equipment_ids' => $message,
                ]);
            }

            // 7. Create the parent borrowing request.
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

    /**
     * Cancel a borrowing request submitted by the authenticated user.
     *
     * Pending, approved and partially approved requests can be cancelled.
     * Pending and approved borrowing items will also be cancelled.
     * Rejected items will retain their original status.
     */
    public function cancelRequest(
        BorrowingRequest $borrowingRequest,
        User $user
    ): BorrowingRequest {
        return DB::transaction(function () use (
            $borrowingRequest,
            $user
        ) {
            // Lock the borrowing request to prevent concurrent changes.
            $request = BorrowingRequest::query()
                ->whereKey($borrowingRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Ensure the request belongs to the authenticated user.
            if ((int) $request->user_id !== (int) $user->id) {
                abort(403, 'You are not authorized to cancel this request.');
            }

            // Only these three request statuses can be cancelled.
            if (!in_array($request->status, [
                'pending',
                'approved',
                'partially_approved',
            ], true)) {
                throw ValidationException::withMessages([
                    'cancellation' =>
                        'This borrowing request cannot be cancelled because of its current status.',
                ]);
            }

            // Cancel items that have not been issued.
            // Rejected items will remain unchanged.
            $request->borrowingItems()
                ->whereIn('status', ['pending', 'approved'])
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            // Update the parent borrowing request.
            $request->status = 'cancelled';
            $request->save();

            return $request->load('borrowingItems');
        }, 3);
    }

    /**
     * Cancel one borrowing item submitted by the authenticated user.
     */
    public function cancelItem(
        BorrowingRequest $borrowingRequest,
        BorrowingItem $borrowingItem,
        User $user
    ): BorrowingRequest {
        return DB::transaction(function () use (
            $borrowingRequest,
            $borrowingItem,
            $user
        ) {
            // Lock the parent request.
            $request = BorrowingRequest::query()
                ->whereKey($borrowingRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Verify ownership.
            if ((int) $request->user_id !== (int) $user->id) {
                abort(403, 'You are not authorized to cancel this request.');
            }

            // Only these parent request statuses allow item cancellation.
            if (!in_array($request->status, [
                'pending',
                'approved',
                'partially_approved',
            ], true)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'This request does not allow individual item cancellation.',
                ]);
            }

            // Ensure the selected item belongs to this request.
            $item = BorrowingItem::query()
                ->whereKey($borrowingItem->id)
                ->where('borrowing_request_id', $request->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Only pending and approved items can be cancelled individually.
            if (!in_array($item->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Only pending or approved items can be cancelled.',
                ]);
            }

            // Cancel only the selected item.
            $item->status = 'cancelled';
            $item->save();

            // Recalculate the parent request status.
            $statuses = $request->borrowingItems()
                ->pluck('status');

            $hasPending = $statuses->contains('pending');
            $hasApproved = $statuses->contains('approved');
            $hasRejected = $statuses->contains('rejected');

            if ($hasPending && $hasApproved) {
                $request->status = 'partially_approved';
            } elseif ($hasPending) {
                $request->status = 'pending';
            } elseif ($hasApproved) {
                $request->status = 'approved';
            } elseif ($hasRejected) {
                $request->status = 'rejected';
            } else {
                $request->status = 'cancelled';
            }

            $request->save();

            return $request->load('borrowingItems');
        }, 3);
    }
}
