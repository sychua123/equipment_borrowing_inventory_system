<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FineController extends Controller
{
    /**
     * Display fines belonging to the authenticated borrower.
     */
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $baseQuery = Fine::query()
            ->whereHas(
                'borrowingItem.borrowingRequest',
                function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                }
            );

        // Summary is calculated using ALL fines, regardless of filters.
        $summary = [
            'total' => (clone $baseQuery)->count(),

            'total_amount' => (clone $baseQuery)
                ->sum('fine_amount'),

            'paid_amount' => (clone $baseQuery)
                ->where('payment_status', 'paid')
                ->sum('fine_amount'),

            'unpaid_amount' => (clone $baseQuery)
                ->where('payment_status', '!=', 'paid')
                ->sum('fine_amount'),

            'paid_count' => (clone $baseQuery)
                ->where('payment_status', 'paid')
                ->count(),

            'unpaid_count' => (clone $baseQuery)
                ->where('payment_status', '!=', 'paid')
                ->count(),
        ];

        // Search by equipment name or fine type.
        $search = trim($request->query('search', ''));

        $finesQuery = (clone $baseQuery)
            ->with([
                'borrowingItem.equipment',
                'finePayments' => function ($query) {
                    $query->where('payment_status', 'successful');
                },
            ]);

        if ($search !== '') {
            $finesQuery->where(function ($query) use ($search) {
                $query->where('fine_type', 'like', "%{$search}%")
                    ->orWhereHas(
                        'borrowingItem.equipment',
                        function ($equipmentQuery) use ($search) {
                            $equipmentQuery->where(
                                'equipment_name',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
            });
        }

        // Filter by fine type.
        $fineType = $request->query('fine_type');

        if (in_array($fineType, ['overdue', 'damage', 'lost'], true)) {
            $finesQuery->where('fine_type', $fineType);
        } else {
            $fineType = '';
        }

        // Filter by payment status.
        $paymentStatus = $request->query('payment_status');

        if (in_array($paymentStatus, [
            'unpaid',
            'partially_paid',
            'paid',
        ], true)) {
            $finesQuery->where('payment_status', $paymentStatus);
        } else {
            $paymentStatus = '';
        }

        // Filter by assessment status.
        $assessmentStatus = $request->query('assessment_status');

        if (in_array($assessmentStatus, [
            'not_required',
            'pending',
            'assessed',
        ], true)) {
            $finesQuery->where('assessment_status', $assessmentStatus);
        } else {
            $assessmentStatus = '';
        }

        // Sorting with an allowed-column whitelist.
        $allowedSortColumns = [
            'issued_at',
            'fine_amount',
            'fine_type',
        ];

        $sortBy = $request->query('sort_by', 'issued_at');

        if (!in_array($sortBy, $allowedSortColumns, true)) {
            $sortBy = 'issued_at';
        }

        $sortDirection = $request->query('sort_direction', 'desc');

        if (!in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = 'desc';
        }

        $finesQuery->orderBy($sortBy, $sortDirection);

        // Secondary sorting for consistent pagination.
        $finesQuery->orderBy('id', 'desc');

        // Allow users to choose how many records to display.
        $perPage = (int) $request->query('per_page', 10);

        if (!in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        // Paginate and preserve search/filter/sort parameters.
        $fines = $finesQuery
            ->paginate($perPage)
            ->withQueryString();

        return view('fines.index', [
            'fines' => $fines,
            'summary' => $summary,
            'search' => $search,
            'fineType' => $fineType,
            'paymentStatus' => $paymentStatus,
            'assessmentStatus' => $assessmentStatus,
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
            'perPage' => $perPage,
        ]);
    }
}
