<?php

declare(strict_types=1);

namespace Foodticket\JetConnect\Endpoints;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

trait DeliveryTime
{
    /**
     * Revise the delivery time the customer sees for an accepted order the restaurant delivers itself. Each call
     * replaces the previous time. JET Connect answers 202 and applies the update asynchronously; an order that is
     * not accepted yet gets a 400, and an order delivered by JET a 403.
     *
     * @throws RequestException
     * @throws ConnectionException
     */
    public function deliveryTime(
        string $brandSlug,
        string $orderId,
        CarbonInterface $estimatedDeliveryTime,
        ?string $apiKey = null,
    ): void {
        $this->request($apiKey)
            ->post(
                "/orders/$brandSlug/$orderId/delivery-time",
                ['estimatedDeliveryTime' => $estimatedDeliveryTime->clone()->utc()->toIso8601ZuluString()]
            )
            ->throw();
    }
}
