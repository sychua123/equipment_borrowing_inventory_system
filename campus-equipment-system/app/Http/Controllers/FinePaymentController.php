<?php

namespace App\Http\Controllers;

use App\Models\Fine;
use App\Services\FinePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FinePaymentController extends Controller
{
    /**
     * Redirect the borrower to Stripe Checkout.
     */
    public function checkout(
        Request $request,
        Fine $fine,
        FinePaymentService $paymentService
    ): RedirectResponse {

        $checkoutUrl = $paymentService->createCheckoutSession(
            $fine,
            $request->user()
        );

        return redirect()->away($checkoutUrl);
    }
}
