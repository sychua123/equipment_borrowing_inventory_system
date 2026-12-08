<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BorrowingItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Support\Ifa;

class BorrowingRecordController extends Controller
{
    /**
     * Retrieve borrowing records within a date range.
     *
     * Module 4 API:
     * GET /api/m2/borrowing-records?from=YYYY-MM-DD&to=YYYY-MM-DD
     */
    public function borrowingRecords(Request $request)
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $items = BorrowingItem::with([
            'equipment.category',
            'borrowingRequest.user',
        ])
            ->whereNotNull('borrow_date')
            ->whereBetween('borrow_date', [
                Carbon::parse($validated['from'])->startOfDay(),
                Carbon::parse($validated['to'])->endOfDay(),
            ])
            ->orderBy('borrow_date')
            ->get();

        $records = $items->map(function (BorrowingItem $item) {
            return $this->formatRecord($item);
        })->values()->all();

        return Ifa::success(
        $request->query('requestID'),
        $records
        );
    }

    /**
     * Retrieve currently overdue borrowing items.
     *
     * Module 4 API:
     * GET /api/m2/overdue-records
     */
    public function overdueRecords()
    {
        $today = Carbon::today();

        $items = BorrowingItem::with([
            'equipment.category',
            'borrowingRequest.user',
        ])
            ->whereIn('status', ['issued', 'overdue'])
            ->whereNull('actual_return_date')
            ->whereDate('expected_return_date', '<', $today)
            ->orderBy('expected_return_date')
            ->get();

        $records = $items->map(function (BorrowingItem $item) {
            return $this->formatRecord($item);
        })->values()->all();

        return Ifa::success(
        request()->query('requestID'),
        $records
        );
    }

    /**
     * Format one borrowing item using Module 4's expected JSON fields.
     */
    private function formatRecord(BorrowingItem $item): array
    {
        $equipment = $item->equipment;
        $request = $item->borrowingRequest;
        $borrower = $request?->user;

        $daysOverdue = $this->calculateOverdueDays($item);

        $status = $item->status;

        // Display overdue when an issued item has passed its deadline.
        if (
            in_array($status, ['issued', 'overdue']) &&
            $item->actual_return_date === null &&
            $daysOverdue > 0
        ) {
            $status = 'overdue';
        }

        return [
            'equipmentID' => (int) $item->equipment_id,
            'equipmentName' => $equipment?->equipment_name ?? '',
            'assetTag' => $equipment?->asset_tag ?? '',
            'category' => $equipment?->category?->category_name ?? '',
            'borrowerName' => $borrower?->name ?? '',
            'borrowDate' => $item->borrow_date
                ? $item->borrow_date->toDateString()
                : '',
            'expectedReturnDate' => $item->expected_return_date->toDateString(),
            'status' => $status,
            'daysOverdue' => $daysOverdue,
        ];
    }

    /**
     * Calculate overdue days using calendar dates.
     *
     * The expected return date is the deadline.
     * Fine/overdue counting starts on the following calendar day.
     */
    private function calculateOverdueDays(BorrowingItem $item): int
    {
        $expectedDate = $item->expected_return_date->copy()->startOfDay();

        if ($item->actual_return_date !== null) {
            $endDate = $item->actual_return_date->copy()->startOfDay();
        } elseif (in_array($item->status, ['issued', 'overdue'])) {
            $endDate = Carbon::today();
        } else {
            return 0;
        }

        if ($endDate->lessThanOrEqualTo($expectedDate)) {
            return 0;
        }

        return (int) $expectedDate->diffInDays($endDate);
    }
}
