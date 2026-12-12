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

        // Calculate summary using ALL fines, not only the current page.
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

        // Retrieve only the current page's fine records.
        $fines = (clone $baseQuery)
            ->with([
                'borrowingItem.equipment',
                'finePayments' => function ($query) {
                    $query->where('payment_status', 'successful');
                },
            ])
            ->latest('issued_at')
            ->paginate(10);

        return view('fines.index', [
            'fines' => $fines,
            'summary' => $summary,
        ]);
    }
}
