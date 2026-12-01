<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function signPayload(string $rawPayload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$rawPayload, $secret);

        return "t={$timestamp},v1={$signature}";
    }

    public function test_webhook_rejects_invalid_signature_when_secret_is_configured(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        $user = User::factory()->create(['is_active' => false]);

        $payload = json_encode([
            'id' => 'evt_invalid',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_1',
                    'client_reference_id' => (string) $user->id,
                    'payment_status' => 'paid',
                ],
            ],
        ]);

        $response = $this->call(
            'POST',
            '/api/stripe/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=invalidsignature',
            ],
            $payload
        );

        $response->assertStatus(400);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_webhook_activates_user_by_client_reference_id_with_valid_signature(): void
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);

        $user = User::factory()->create(['is_active' => false]);

        $payload = json_encode([
            'id' => 'evt_valid_1',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_valid',
                    'client_reference_id' => (string) $user->id,
                    'payment_status' => 'paid',
                    'amount_total' => 9900,
                ],
            ],
        ]);

        $response = $this->call(
            'POST',
            '/api/stripe/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $this->signPayload($payload, $secret),
            ],
            $payload
        );

        $response->assertOk()->assertJson(['status' => 'success']);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_webhook_falls_back_to_customer_email_when_client_reference_id_is_missing(): void
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);

        $user = User::factory()->create([
            'email' => 'member@millyfit.test',
            'is_active' => false,
        ]);

        $payload = json_encode([
            'id' => 'evt_email_fallback',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_fallback',
                    'payment_status' => 'paid',
                    'customer_details' => [
                        'email' => 'member@millyfit.test',
                    ],
                ],
            ],
        ]);

        $response = $this->call(
            'POST',
            '/api/stripe/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $this->signPayload($payload, $secret),
            ],
            $payload
        );

        $response->assertOk()->assertJson(['status' => 'success']);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_webhook_does_not_activate_unpaid_checkout_session(): void
    {
        $secret = 'whsec_test_secret';
        config(['services.stripe.webhook_secret' => $secret]);

        $user = User::factory()->create(['is_active' => false]);

        $payload = json_encode([
            'id' => 'evt_unpaid',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_unpaid',
                    'client_reference_id' => (string) $user->id,
                    'payment_status' => 'unpaid',
                ],
            ],
        ]);

        $response = $this->call(
            'POST',
            '/api/stripe/webhook',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $this->signPayload($payload, $secret),
            ],
            $payload
        );

        $response->assertOk()->assertJson(['status' => 'ignored']);
        $this->assertFalse($user->fresh()->is_active);
    }
}
