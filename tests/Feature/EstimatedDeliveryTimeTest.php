<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Foodticket\JetConnect\Endpoints\JetConnectApi;
use Foodticket\JetConnect\JetConnectServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;

class EstimatedDeliveryTimeTest extends TestCase
{
    private const string API_URL = 'https://api.flytplatform.com';

    protected function getPackageProviders($app): array
    {
        return [JetConnectServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('jet-connect.api_url', self::API_URL);
        $app['config']->set('jet-connect.api_key', 'global-api-key');
    }

    #[Test]
    public function sent_to_pos_success_sends_the_estimated_delivery_time_in_utc(): void
    {
        Http::fake([self::API_URL.'/*' => Http::response(status: 204)]);

        $this->api()->sentToPosSuccess(
            orderId: 'order-1',
            apiKey: 'client-api-key',
            estimatedDeliveryTime: CarbonImmutable::parse('2026-09-17 20:45:00', 'Europe/Amsterdam'),
        );

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === self::API_URL.'/order/order-1/sent-to-pos-success'
            && $request->header('X-Flyt-Api-Key') === ['client-api-key']
            && $request['estimatedDeliveryTime'] === '2026-09-17T18:45:00Z'
            && $request->hasHeader('Content-Type', 'application/json'));
    }

    #[Test]
    public function sent_to_pos_success_leaves_out_the_estimated_delivery_time_when_there_is_none(): void
    {
        Http::fake([self::API_URL.'/*' => Http::response(status: 204)]);

        $this->api()->sentToPosSuccess(orderId: 'order-1');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('X-Flyt-Api-Key', 'global-api-key')
            && $request->data() !== []
            && ! array_key_exists('estimatedDeliveryTime', $request->data()));
    }

    #[Test]
    public function delivery_time_posts_the_estimated_delivery_time_to_the_brand_order_endpoint(): void
    {
        Http::fake([self::API_URL.'/*' => Http::response([
            'orderId' => 'order-1',
            'message' => 'Delivery time update accepted',
        ], 202)]);

        $this->api()->deliveryTime(
            brandSlug: 'ta-nl-foodticket',
            orderId: 'order-1',
            estimatedDeliveryTime: CarbonImmutable::parse('2026-09-17 21:10:00', 'Europe/Amsterdam'),
            apiKey: 'client-api-key',
        );

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === self::API_URL.'/orders/ta-nl-foodticket/order-1/delivery-time'
            && $request->header('X-Flyt-Api-Key') === ['client-api-key']
            && $request->data() === ['estimatedDeliveryTime' => '2026-09-17T19:10:00Z']);
    }

    #[Test]
    public function delivery_time_throws_when_jet_connect_refuses_the_update(): void
    {
        Http::fake([self::API_URL.'/*' => Http::response([
            'reason' => 'errCodeUnknown',
            'message' => 'Order has not been accepted; ETA update is not permitted',
            'orderId' => 'order-1',
        ], 400)]);

        $this->expectException(RequestException::class);

        $this->api()->deliveryTime(
            brandSlug: 'ta-nl-foodticket',
            orderId: 'order-1',
            estimatedDeliveryTime: CarbonImmutable::now(),
        );
    }

    private function api(): JetConnectApi
    {
        return new JetConnectApi();
    }
}
