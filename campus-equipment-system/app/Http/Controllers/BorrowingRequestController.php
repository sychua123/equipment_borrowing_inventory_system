<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBorrowingRequestRequest;
use App\Models\BorrowingRequest;
use App\Services\Borrowing\BorrowableEquipmentService;
use App\Services\Borrowing\BorrowingRequestService;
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
        $borrowings = BorrowingRequest::query()
            ->with([
                'borrowingItems.equipment',
            ])
            ->where('user_id', $request->user()->id)
            ->latest('request_date')
            ->paginate(10);

        return view('borrowings.index', [
            'borrowings' => $borrowings,
        ]);
    }
}
