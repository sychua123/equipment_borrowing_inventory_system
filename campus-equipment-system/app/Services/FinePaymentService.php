<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\FinePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\StripeClient;
use Throwable;

class FinePaymentService
{
    /**
     * Create or reuse a Stripe Checkout Session for full fine payment.
     */
    public function createCheckoutSession(Fine $fine, User $user): string
    {
        // Step 1: Validate the fine and prepare a payment record.
        $payment = DB::transaction(function () use ($fine, $user) {

            $lockedFine = Fine::query()
                ->lockForUpdate()
                ->findOrFail($fine->id);

            // Verify fine ownership.
            $ownerId = $lockedFine->borrowingItem()
                ->with('borrowingRequest')
                ->first()
                ?->borrowingRequest
                ?->user_id;

            if ((int) $ownerId !== (int) $user->id) {
                abort(403, 'You are not authorised to pay this fine.');
            }

            if ($lockedFine->assessment_status === 'pending') {
                abort(422, 'This fine has not been assessed yet.');
            }

            if ($lockedFine->payment_status === 'paid') {
                abort(422, 'This fine has already been paid.');
            }

            $fineAmount = round((float) $lockedFine->fine_amount, 2);

            if ($fineAmount <= 0) {
                abort(422, 'This fine does not have a valid payment amount.');
            }

            // Full payment only: reject any fine with a previous
            // successful payment transaction.
            $amountPaid = (float) $lockedFine->finePayments()
                ->where('payment_status', 'successful')
                ->sum('amount');

            if ($amountPaid > 0) {
                abort(
                    422,
                    'This fine already has a successful payment. Partial payments are not supported.'
                );
            }

            // Reuse an existing pending payment attempt if available.
            $existingPayment = $lockedFine->finePayments()
                ->where('payment_status', 'pending')
                ->latest('id')
                ->first();

            if ($existingPayment) {
                return [
                    'payment' => $existingPayment,
                    'amount' => $fineAmount,
                    'is_new' => false,
                ];
            }

            // Create a new pending payment for the entire fine.
            $payment = FinePayment::create([
                'fine_id' => $lockedFine->id,
                'payment_reference' => 'FP-' . Str::upper(Str::random(20)),
                'amount' => $fineAmount,
                'currency' => 'MYR',
                'payment_status' => 'pending',
            ]);

            return [
                'payment' => $payment,
                'amount' => $fineAmount,
                'is_new' => true,
            ];
        });

        $paymentRecord = $payment['payment'];

        $stripe = new StripeClient(config('services.stripe.secret'));

        // Step 2: Reuse an existing active Checkout Session.
        if (! $payment['is_new']) {

            if (! $paymentRecord->stripe_checkout_session_id) {
                abort(
                    409,
                    'A payment session is already being prepared. Please try again shortly.'
                );
            }

            try {
                $existingSession = $stripe->checkout->sessions->retrieve(
                    $paymentRecord->stripe_checkout_session_id
                );

                if (
                    $existingSession->status === 'open' &&
                    $existingSession->url
                ) {
                    return $existingSession->url;
                }

                if ($existingSession->status === 'complete') {
                    abort(
                        409,
                        'Your payment is being confirmed. Please refresh your fines page shortly.'
                    );
                }

                // Previous Checkout Session expired.
                $paymentRecord->update([
                    'payment_status' => 'failed',
                ]);

            } catch (Throwable $exception) {

                if (
                    $exception instanceof
                    \Symfony\Component\HttpKernel\Exception\HttpException
                ) {
                    throw $exception;
                }

                report($exception);

                abort(
                    503,
                    'Unable to verify your existing payment session. Please try again later.'
                );
            }

            // Create a fresh payment attempt.
            return $this->createCheckoutSession($fine, $user);
        }

        // Step 3: Create Stripe Checkout Session outside DB transaction.
        try {
            $session = $stripe->checkout->sessions->create([
                'mode' => 'payment',

                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => 'myr',
                        'unit_amount' => (int) round(
                            $payment['amount'] * 100
                        ),
                        'product_data' => [
                            'name' => 'Campus Equipment Fine',
                            'description' => 'Payment reference: '
                                . $paymentRecord->payment_reference,
                        ],
                    ],
                ]],

                'metadata' => [
                    'fine_id' => (string) $fine->id,
                    'fine_payment_id' => (string) $paymentRecord->id,
                    'payment_reference' => $paymentRecord->payment_reference,
                ],

                'success_url' => route('fines.index')
                    . '?payment=success&session_id={CHECKOUT_SESSION_ID}',

                'cancel_url' => route('fines.index')
                    . '?payment=cancelled',
            ], [
                'idempotency_key' => $paymentRecord->payment_reference,
            ]);

            // Step 4: Save Stripe Checkout Session ID.
            $paymentRecord->update([
                'stripe_checkout_session_id' => $session->id,
            ]);

            return $session->url;

        } catch (Throwable $exception) {

            $paymentRecord->update([
                'payment_status' => 'failed',
            ]);

            report($exception);

            abort(
                500,
                'Unable to create the Stripe Checkout Session.'
            );
        }
    }
}
