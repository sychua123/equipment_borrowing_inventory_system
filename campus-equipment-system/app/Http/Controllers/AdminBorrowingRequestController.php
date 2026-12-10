<?php

namespace App\Http\Controllers;

use App\Models\BorrowingRequest;
use App\Models\BorrowingItem;
use App\Services\Borrowing\AdminBorrowingApprovalService;
use App\Services\Borrowing\EquipmentIssuanceService;
use App\Services\Borrowing\EquipmentReturnService;
use Illuminate\Http\Request;
use RuntimeException;

class AdminBorrowingRequestController extends Controller
{
    /**
     * Display all borrowing requests for Admin.
     */
    public function index(Request $request)
    {
        // Validate search and filter inputs.
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'in:pending,approved,partially_approved,rejected,issued,partially_returned,returned,cancelled',
            ],
        ]);

        // Retrieve actual dashboard statistics.
        $statistics = [
            'total' => BorrowingRequest::count(),
            'pending' => BorrowingRequest::where('status', 'pending')->count(),
            'approved' => BorrowingRequest::where('status', 'approved')->count(),
            'rejected' => BorrowingRequest::where('status', 'rejected')->count(),
        ];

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

        // Display pending requests first.
        $borrowings = $query
            ->orderByRaw("
                CASE
                    WHEN status = 'pending' THEN 0
                    ELSE 1
                END
            ")
            ->orderByDesc('request_date')
            ->paginate(10)
            ->withQueryString();

        return view('admin.borrowings.index', [
            'borrowings' => $borrowings,
            'statistics' => $statistics,
            'selectedStatus' => $validated['status'] ?? '',
            'search' => $validated['search'] ?? '',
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

            'decisions.*.item_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],

            'decisions.*.decision' => [
                'required',
                'in:approved,rejected',
            ],

            'decisions.*.rejection_reason' => [
                'nullable',
                'string',
                'max:1000',
            ],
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
        // Ensure the equipment item belongs to this borrowing request.
        abort_unless(
            $item->borrowing_request_id === $borrowing->id,
            404
        );

        try {
            $issuanceService->issue(
                $item->id,
                request()->user()
            );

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
        // Ensure the item belongs to this borrowing request.
        abort_unless(
            $item->borrowing_request_id === $borrowing->id,
            404
        );

        // Validate the return condition and damage description.
        $validated = $request->validate([
            'return_condition' => [
                'required',
                'in:good,minor_damage,major_damage',
            ],

            'damage_description' => [
                'required_if:return_condition,minor_damage,major_damage',
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        // Process the equipment return.
        try {
            $returnService->returnItem(
                $item->id,
                $request->user(),
                $validated['return_condition'],
                $validated['damage_description'] ?? null
            );
        } catch (\RuntimeException $exception) {

            // Return to the borrowing details page if Module 3 fails.
            return redirect()
                ->route('admin.borrowings.show', $borrowing->id)
                ->withInput()
                ->withErrors([
                    'damage_report' => $exception->getMessage(),
                ]);
        }

        return redirect()
            ->route('admin.borrowings.show', $borrowing->id)
            ->with('success', 'Equipment returned successfully.');
    }
}
