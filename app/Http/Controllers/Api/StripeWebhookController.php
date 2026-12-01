<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripeWebhookController extends Controller
{
    public function handleWebhook(Request $request): JsonResponse
    {
        $secret = config('services.stripe.webhook_secret');

        if (filled($secret) && ! $this->hasValidSignature($request, (string) $secret)) {
            Log::warning('Stripe Webhook rejected due to invalid signature.', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $payload = $request->all();
        $type = $payload['type'] ?? 'unknown';

        Log::info('Stripe Webhook Received: '.$type, [
            'event_id' => $payload['id'] ?? null,
        ]);

        if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
            $session = $payload['data']['object'] ?? [];
            $paymentStatus = $session['payment_status'] ?? null;

            if ($paymentStatus !== null && ! in_array($paymentStatus, ['paid', 'no_payment_required'], true)) {
                Log::info('Stripe checkout session not paid yet; skipping activation.', [
                    'session_id' => $session['id'] ?? null,
                    'payment_status' => $paymentStatus,
                ]);

                return response()->json(['status' => 'ignored']);
            }

            $userId = $session['client_reference_id'] ?? null;
            $email = $session['customer_details']['email'] ?? $session['customer_email'] ?? null;

            $user = $userId ? User::find($userId) : null;

            if (! $user && filled($email)) {
                $user = User::where('email', $email)->first();
            }

            if ($user) {
                $user->is_active = true;
                $user->save();

                Log::info("User {$user->id} activated successfully via Stripe webhook.", [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'session_id' => $session['id'] ?? null,
                    'amount_total' => $session['amount_total'] ?? null,
                ]);
            } else {
                Log::error('Stripe webhook received for unknown user.', [
                    'client_reference_id' => $userId,
                    'email' => $email,
                    'session_id' => $session['id'] ?? null,
                ]);
            }
        } elseif ($type === 'invoice.payment_failed') {
            $invoice = $payload['data']['object'] ?? [];
            Log::warning('Stripe invoice payment failed.', [
                'customer_email' => $invoice['customer_email'] ?? null,
                'invoice_id' => $invoice['id'] ?? null,
            ]);
        } elseif ($type === 'customer.subscription.deleted') {
            $subscription = $payload['data']['object'] ?? [];
            Log::info('Stripe subscription deleted.', [
                'subscription_id' => $subscription['id'] ?? null,
                'customer' => $subscription['customer'] ?? null,
            ]);
        }

        return response()->json(['status' => 'success']);
    }

    protected function hasValidSignature(Request $request, string $secret, int $tolerance = 300): bool
    {
        $header = $request->header('Stripe-Signature');

        if (! is_string($header) || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }

            if ($pair[0] === 't') {
                $timestamp = $pair[1];
            } elseif ($pair[0] === 'v1') {
                $signatures[] = $pair[1];
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || $signatures === []) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
