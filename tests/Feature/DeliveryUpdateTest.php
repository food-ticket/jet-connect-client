<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Foodticket\JetConnect\Endpoints\JetConnectApi;
use Foodticket\JetConnect\Enums\DeliveryStatus;
use Foodticket\JetConnect\JetConnectServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class DeliveryUpdateTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [JetConnectServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('jet-connect.api_url', 'https://api.flytplatform.com');
        $app['config']->set('jet-connect.api_key', 'default-api-key');
    }

    #[Test]
    public function it_posts_a_status_with_courier_to_the_delivery_update_endpoint(): void
    {
        Http::fake(['*' => Http::response(null, 202)]);

        new JetConnectApi()->deliveryUpdate(
            orderId: 'order-123',
            occurredAt: Carbon::parse('2026-10-29 15:02:00', 'Europe/Amsterdam'),
            status: DeliveryStatus::ASSIGNED,
            courierId: 'courier-1',
            apiKey: 'client-api-key',
        );

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.flytplatform.com/order/order-123/delivery-update'
            && $request->hasHeader('X-Flyt-Api-Key', 'client-api-key')
            && $request->data() === [
                'occurredAt' => '2026-10-29T14:02:00Z',
                'courierId' => 'courier-1',
                'status' => 'assigned',
            ]);
    }

    #[Test]
    public function it_sends_the_eta_as_a_utc_estimated_delivery_time(): void
    {
        Http::fake(['*' => Http::response(null, 202)]);

        new JetConnectApi()->deliveryUpdate(
            orderId: 'order-123',
            occurredAt: Carbon::parse('2026-10-29T14:20:00Z'),
            estimatedDeliveryTime: Carbon::parse('2026-10-29 15:40:00', 'Europe/Amsterdam'),
        );

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            'occurredAt' => '2026-10-29T14:20:00Z',
            'eta' => ['estimatedDeliveryTime' => '2026-10-29T14:40:00Z'],
        ]);
    }

    #[Test]
    public function it_only_sends_the_reason_with_a_final_status(): void
    {
        Http::fake(['*' => Http::response(null, 202)]);

        $api = new JetConnectApi();
        $occurredAt = Carbon::parse('2026-10-29T14:12:00Z');

        $api->deliveryUpdate('order-123', $occurredAt, DeliveryStatus::CANCELLED, reason: 'Customer cancelled');
        $api->deliveryUpdate('order-123', $occurredAt, DeliveryStatus::DELIVERED, 'courier-1', reason: 'Ignored');

        Http::assertSent(fn (Request $request): bool => $request->data() === [
            'occurredAt' => '2026-10-29T14:12:00Z',
            'status' => 'cancelled',
            'reason' => 'Customer cancelled',
        ]);
        Http::assertSent(fn (Request $request): bool => $request->data() === [
            'occurredAt' => '2026-10-29T14:12:00Z',
            'courierId' => 'courier-1',
            'status' => 'delivered',
        ]);
    }

    #[Test]
    public function it_throws_when_jet_connect_rejects_the_update(): void
    {
        Http::fake(['*' => Http::response(['message' => 'status moves backwards'], 400)]);

        $this->expectException(RequestException::class);

        new JetConnectApi()->deliveryUpdate(
            'order-123',
            Carbon::parse('2026-10-29T14:12:00Z'),
            DeliveryStatus::ASSIGNED,
            'courier-1',
        );
    }
}
