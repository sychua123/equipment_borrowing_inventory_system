<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Models\FinePayment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        // 1. Verify Stripe webhook signature.
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        if (! $signature || ! $webhookSecret) {
            return response('Invalid webhook configuration.', 400);
        }

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );
        } catch (UnexpectedValueException $exception) {
            return response('Invalid payload.', 400);
        } catch (SignatureVerificationException $exception) {
            return response('Invalid Stripe signature.', 400);
        }

        // 2. Process supported Stripe events.
        try {
            switch ($event->type) {

                case 'checkout.session.completed':
                    $session = $event->data->object;

                    // Some payment methods complete asynchronously.
                    if ($session->payment_status === 'paid') {
                        $this->markPaymentSuccessful($session);
                    }

                    break;

                case 'checkout.session.async_payment_succeeded':
                    $session = $event->data->object;

                    if ($session->payment_status !== 'paid') {
                        throw new \RuntimeException(
                            'Stripe reported asynchronous success without a paid session.'
                        );
                    }

                    $this->markPaymentSuccessful($session);

                    break;

                case 'checkout.session.async_payment_failed':
                    $session = $event->data->object;

                    $this->markPaymentFailed($session);

                    break;

                case 'checkout.session.expired':
                    $session = $event->data->object;

                    $this->markPaymentFailed($session);

                    break;

                default:
                    // Ignore events unrelated to fine payments.
                    break;
            }

        } catch (\Throwable $exception) {

            Log::error('Stripe webhook processing failed.', [
                'event_id' => $event->id,
                'event_type' => $event->type,
                'error' => $exception->getMessage(),
            ]);

            // Stripe can retry events when it receives HTTP 500.
            return response('Webhook processing failed.', 500);
        }

        return response('Webhook received.', 200);
    }

    
    /**
     * Mark a Stripe Checkout payment as successful.
     * Full payment only.
     */
    private function markPaymentSuccessful(object $session): void
    {
        $paymentId = $session->metadata->fine_payment_id ?? null;
        $fineId = $session->metadata->fine_id ?? null;
        $paymentReference = $session->metadata->payment_reference ?? null;

        if (
            ! $paymentId ||
            ! ctype_digit((string) $paymentId) ||
            ! $fineId ||
            ! ctype_digit((string) $fineId) ||
            ! $paymentReference
        ) {
            throw new \RuntimeException(
                'Missing or invalid fine payment metadata.'
            );
        }

        $existingPayment = FinePayment::query()->find($paymentId);

        if (! $existingPayment) {
            throw new \RuntimeException('Fine payment record not found.');
        }

        DB::transaction(function () use (
            $session,
            $existingPayment,
            $paymentId,
            $fineId,
            $paymentReference
        ) {
            // Lock fine first, then payment.
            $fine = Fine::query()
                ->lockForUpdate()
                ->findOrFail($existingPayment->fine_id);

            $payment = FinePayment::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

            // Verify all payment references.
            if (
                (string) $fine->id !== (string) $fineId ||
                (string) $payment->fine_id !== (string) $fineId ||
                $payment->payment_reference !== $paymentReference ||
                $payment->stripe_checkout_session_id !== $session->id
            ) {
                throw new \RuntimeException(
                    'Stripe payment reference validation failed.'
                );
            }

            // Duplicate webhook delivery: do not process twice.
            if ($payment->payment_status === 'successful') {
                return;
            }

            if ($payment->payment_status !== 'pending') {
                throw new \RuntimeException(
                    'This payment attempt is no longer pending.'
                );
            }

            if ($session->payment_status !== 'paid') {
                throw new \RuntimeException(
                    'Stripe has not confirmed payment.'
                );
            }

            // Full payment only: the payment must equal the entire fine.
            $fineAmount = (int) round(
                (float) $fine->fine_amount * 100
            );

            $paymentAmount = (int) round(
                (float) $payment->amount * 100
            );

            if (
                $fineAmount <= 0 ||
                $paymentAmount !== $fineAmount ||
                (int) $session->amount_total !== $fineAmount ||
                strtolower((string) $session->currency) !== 'myr' ||
                strtoupper($payment->currency) !== 'MYR'
            ) {
                throw new \RuntimeException(
                    'Stripe payment does not match the full fine amount.'
                );
            }

            // Reject another successful transaction for this fine.
            $hasPreviousSuccessfulPayment = $fine->finePayments()
                ->where('payment_status', 'successful')
                ->where('id', '!=', $payment->id)
                ->exists();

            if ($hasPreviousSuccessfulPayment) {
                throw new \RuntimeException(
                    'Another successful payment already exists for this fine.'
                );
            }

            if ($fine->payment_status === 'paid') {
                throw new \RuntimeException(
                    'This fine has already been paid.'
                );
            }

            // Save successful payment.
            $paymentIntentId = $session->payment_intent ?? null;

            $payment->update([
                'stripe_payment_intent_id' => is_string($paymentIntentId)
                    ? $paymentIntentId
                    : null,
                'payment_status' => 'successful',
                'paid_at' => now(),
            ]);

            // Full payment only: directly mark the fine as paid.
            $fine->payment_status = 'paid';
            $fine->saveOrFail();
        });
    }

    /**
     * Mark an asynchronously failed Stripe payment.
     */
    private function markPaymentFailed(object $session): void
    {
        $paymentId = $session->metadata->fine_payment_id ?? null;

        if (! $paymentId || ! ctype_digit((string) $paymentId)) {
            throw new \RuntimeException(
                'Missing or invalid fine payment metadata.'
            );
        }

        $existingPayment = FinePayment::query()
            ->find($paymentId);

        if (! $existingPayment) {
            throw new \RuntimeException(
                'Fine payment record not found.'
            );
        }

        DB::transaction(function () use (
            $session,
            $existingPayment,
            $paymentId
        ) {

            Fine::query()
                ->lockForUpdate()
                ->findOrFail($existingPayment->fine_id);

            $payment = FinePayment::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

            if (
                $payment->stripe_checkout_session_id !== $session->id
            ) {
                throw new \RuntimeException(
                    'Stripe Checkout Session ID mismatch.'
                );
            }

            // Never downgrade a successful payment.
            if ($payment->payment_status !== 'pending') {
                return;
            }

            $payment->update([
                'payment_status' => 'failed',
            ]);
        });
    }
}