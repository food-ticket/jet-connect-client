<?php

declare(strict_types=1);

namespace Foodticket\JetConnect\Endpoints;

use Carbon\CarbonInterface;
use Foodticket\JetConnect\Enums\DeliveryStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

trait DeliveryUpdate
{
    /**
     * Send a delivery tracking update for an order the restaurant delivers with its own couriers.
     *
     * A courierId is required with ASSIGNED and with any later status sent before a courier was assigned.
     * The reason is only used with CANCELLED and REJECTED.
     *
     * @throws RequestException
     * @throws ConnectionException
     */
    public function deliveryUpdate(
        string $orderId,
        CarbonInterface $occurredAt,
        ?DeliveryStatus $status = null,
        ?string $courierId = null,
        ?string $reason = null,
        ?CarbonInterface $estimatedDeliveryTime = null,
        ?string $deliveryReference = null,
        ?string $apiKey = null,
    ): void {
        $data = [
            'occurredAt' => $occurredAt->clone()->utc()->toIso8601ZuluString(),
            'courierId' => $courierId,
            'deliveryReference' => $deliveryReference,
            'status' => $status?->value,
            'reason' => in_array($status, [DeliveryStatus::CANCELLED, DeliveryStatus::REJECTED], true) ? $reason : null,
            'eta' => $estimatedDeliveryTime === null ? null : [
                'estimatedDeliveryTime' => $estimatedDeliveryTime->clone()->utc()->toIso8601ZuluString(),
            ],
        ];

        $this->request($apiKey)
            ->post(
                "/order/$orderId/delivery-update",
                array_filter($data, fn (mixed $value): bool => $value !== null)
            )
            ->throw();
    }
}
