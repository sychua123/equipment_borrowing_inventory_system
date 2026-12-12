<?php

namespace App\Http\Controllers;

use App\Models\BorrowingRequest;
use App\Models\BorrowingItem;
use App\Services\Borrowing\AdminBorrowingApprovalService;
use App\Services\Borrowing\EquipmentIssuanceService;
use App\Services\Borrowing\EquipmentReturnService;
use App\Services\Borrowing\LostEquipmentService;
use Illuminate\Http\Request;
use RuntimeException;

class AdminBorrowingRequestController extends Controller
{
    /**
     * Display all borrowing requests for Admin.
     */
    public function index(Request $request)
    {
        // Validate search, status filter and sorting inputs.
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'in:pending,approved,partially_approved,rejected,issued,partially_returned,returned,cancelled,lost',
            ],
            'sort' => [
                'nullable',
                'in:request_id,borrower,borrowing_date,equipment,submitted',
            ],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);

        // Retrieve actual dashboard statistics.
        $statistics = [
            'total' => BorrowingRequest::count(),
            'pending' => BorrowingRequest::where('status', 'pending')->count(),
            'approved' => BorrowingRequest::where('status', 'approved')->count(),
            'rejected' => BorrowingRequest::where('status', 'rejected')->count(),
        ];

        // Sorting options are restricted to this allowlist to prevent
        // user-supplied column names from entering the SQL query.
        $sortBy = $validated['sort'] ?? null;
        $sortDirection = $validated['direction'] ?? 'asc';

        // Retrieve borrowing requests.
        $query = BorrowingRequest::query()
            ->with([
                'user',
                'borrowingItems.equipment',
            ])
            ->withCount('borrowingItems');

        // Filter by status.
        $query->when(
            $validated['status'] ?? null,
            function ($query, $status) {
                $query->where('status', $status);
            }
        );

        // Search by request ID, borrower or equipment.
        $query->when(
            $validated['search'] ?? null,
            function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('public_id', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('borrowingItems.equipment', function ($equipmentQuery) use ($search) {
                            $equipmentQuery
                                ->where('equipment_name', 'like', "%{$search}%")
                                ->orWhere('asset_tag', 'like', "%{$search}%");
                        });
                });
            }
        );

        // Apply the selected sort. The default keeps pending requests first,
        // followed by the most recently submitted requests.
        if ($sortBy !== null) {
            switch ($sortBy) {
                case 'request_id':
                    $query->orderBy('public_id', $sortDirection)
                        ->orderBy('id');
                    break;

                case 'borrower':
                    $query->orderBy(
                        BorrowingRequest::query()
                            ->select('name')
                            ->from('users')
                            ->whereColumn('users.id', 'borrowing_requests.user_id')
                            ->limit(1),
                        $sortDirection
                    )->orderBy('borrowing_requests.id');
                    break;

                case 'borrowing_date':
                    $query->orderBy('requested_borrow_date', $sortDirection)
                        ->orderBy('id');
                    break;

                case 'equipment':
                    // Equipment is sorted by the number of items in each request.
                    $query->orderBy('borrowing_items_count', $sortDirection)
                        ->orderBy('id');
                    break;

                case 'submitted':
                    $query->orderBy('request_date', $sortDirection)
                        ->orderBy('id');
                    break;
            }
        } else {
            $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('request_date');
        }

        $borrowings = $query
            ->paginate(10)
            ->withQueryString();

        return view('admin.borrowings.index', [
            'borrowings' => $borrowings,
            'statistics' => $statistics,
            'selectedStatus' => $validated['status'] ?? '',
            'search' => $validated['search'] ?? '',
            'sortBy' => $sortBy ?? '',
            'sortDirection' => $sortDirection,
        ]);
    }

    /**
     * Display detailed information about a borrowing request.
     */
    public function show(BorrowingRequest $borrowing)
    {
        $borrowing->load([
            'user',
            'borrowingItems.equipment',
        ]);

        return view('admin.borrowings.show', [
            'borrowing' => $borrowing,
        ]);
    }

    /**
     * Review all equipment items in a borrowing request.
     */
    public function review(
        Request $request,
        BorrowingRequest $borrowing,
        AdminBorrowingApprovalService $approvalService
    ) {
        $validated = $request->validate([
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.item_id' => ['required', 'integer', 'min:1', 'distinct'],
            'decisions.*.decision' => ['required', 'in:approved,rejected'],
            'decisions.*.rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $approvalService->review(
            $borrowing->id,
            $request->user(),
            $validated['decisions']
        );

        $message = match ($result->status) {
            'approved' => 'All equipment items have been approved.',
            'partially_approved' => 'Borrowing request partially approved.',
            'rejected' => 'All equipment items have been rejected.',
            default => 'Borrowing request reviewed successfully.',
        };

        return redirect()
            ->route('admin.borrowings.show', $borrowing->id)
            ->with('success', $message);
    }

    /**
     * Issue one approved equipment item to the borrower.
     */
    public function issue(
        BorrowingRequest $borrowing,
        BorrowingItem $item,
        EquipmentIssuanceService $issuanceService
    ) {
        abort_unless($item->borrowing_request_id === $borrowing->id, 404);

        try {
            $issuanceService->issue($item->id, request()->user());

            return redirect()
                ->route('admin.borrowings.show', $borrowing->id)
                ->with('success', 'Equipment issued successfully.');
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admin.borrowings.show', $borrowing->id)
                ->with('error', $exception->getMessage());
        }
    }

    /**
     * Return one issued equipment item.
     */
    public function returnItem(
        Request $request,
        BorrowingRequest $borrowing,
        BorrowingItem $item,
        EquipmentReturnService $returnService
    ) {
        abort_unless($item->borrowing_request_id === $borrowing->id, 404);

        $validated = $request->validate([
            'return_condition' => ['required', 'in:good,minor_damage,major_damage'],
            'damage_description' => [
                'required_if:return_condition,minor_damage,major_damage',
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        try {
            $returnService->returnItem(
                $item->id,
                $request->user(),
                $validated['return_condition'],
                $validated['damage_description'] ?? null
            );
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('admin.borrowings.show', $borrowing->id)
                ->withInput()
                ->withErrors(['damage_report' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.borrowings.show', $borrowing->id)
            ->with('success', 'Equipment returned successfully.');
    }

    /**
     * Mark one issued equipment item as lost.
     */
    public function markAsLost(
        Request $request,
        BorrowingRequest $borrowing,
        BorrowingItem $item,
        LostEquipmentService $lostEquipmentService
    ) {
        abort_unless($item->borrowing_request_id === $borrowing->id, 404);

        $validated = $request->validate([
            'replacement_cost' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
        ]);

        try {
            $lostEquipmentService->markAsLost(
                $item->id,
                $request->user(),
                (float) $validated['replacement_cost']
            );
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('admin.borrowings.show', $borrowing->id)
                ->withInput()
                ->withErrors(['lost' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.borrowings.show', $borrowing->id)
            ->with('success', 'Equipment marked as lost and replacement fine created successfully.');
    }
}
