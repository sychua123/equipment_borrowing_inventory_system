<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBorrowingRequestRequest;
use App\Models\BorrowingRequest;
use App\Services\Borrowing\BorrowableEquipmentService;
use App\Services\Borrowing\BorrowingRequestService;
use App\Models\BorrowingItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class BorrowingRequestController extends Controller
{
    public function __construct(
        private BorrowableEquipmentService $equipmentService,
        private BorrowingRequestService $borrowingService
    ) {
    }

    /**
     * Display the borrowing request form.
     */
    public function create(): View
    {
        $result = $this->equipmentService->availableEquipment();

        return view('borrowings.create', [
            'equipment' => $result->data,
            'availabilityError' => $result->ok
                ? null
                : $result->notice(),
        ]);
    }

    /**
     * Store a new borrowing request.
     */
    public function store(
        StoreBorrowingRequestRequest $request
    ): RedirectResponse {
        try {
            $borrowingRequest = $this->borrowingService->createRequest(
                $request->user(),
                $request->validated()
            );

            return redirect()
                ->route('borrowings.index')
                ->with(
                    'success',
                    'Your borrowing request has been submitted successfully.'
                );

        } catch (ValidationException $e) {
            throw $e;
        }
    }

    
    /**
     * Display the authenticated user's borrowing requests.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:submitted,borrowing_date'],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'in:5,10,15'],
        ]);

        $search = $validated['search'] ?? '';
        $sort = $validated['sort'] ?? 'submitted';
        $direction = $validated['direction'] ?? 'desc';
        $perPage = (int) ($validated['per_page'] ?? 5);

        $query = BorrowingRequest::query()
            ->with([
                'borrowingItems.equipment',
            ])
            // Only retrieve requests belonging to the logged-in user.
            ->where('user_id', $request->user()->id);

        // Search by borrowing request ID, equipment name or asset tag.
        if ($search !== '') {
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('public_id', 'like', "%{$search}%")
                    ->orWhereHas('borrowingItems.equipment', function ($equipmentQuery) use ($search) {
                        $equipmentQuery
                            ->where('equipment_name', 'like', "%{$search}%")
                            ->orWhere('asset_tag', 'like', "%{$search}%");
                    });
            });
        }

        // Sort by the selected date.
        if ($sort === 'borrowing_date') {
            $query->orderBy('requested_borrow_date', $direction);
        } else {
            $query->orderBy('request_date', $direction);
        }

        // Use the request ID as a secondary ordering field.
        $query->orderBy('id', 'desc');

        $borrowings = $query
            ->paginate($perPage)
            ->withQueryString();

        return view('borrowings.index', [
            'borrowings' => $borrowings,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
        ]);
    }

    /**
     * Cancel the authenticated user's borrowing request.
     */
    public function cancel(BorrowingRequest $borrowing): RedirectResponse
    {
        $this->borrowingService->cancelRequest(
            $borrowing,
            request()->user()
        );

        return redirect()
            ->route('borrowings.index')
            ->with(
                'success',
                'Your borrowing request has been cancelled successfully.'
            );
    }

    /**
     * Cancel one equipment item in a borrowing request.
     */
    public function cancelItem(
        BorrowingRequest $borrowing,
        BorrowingItem $item
    ): RedirectResponse {
        $this->borrowingService->cancelItem(
            $borrowing,
            $item,
            request()->user()
        );

        return redirect()
            ->route('borrowings.index')
            ->with(
                'success',
                'The selected equipment item has been cancelled successfully.'
            );
    }
}
