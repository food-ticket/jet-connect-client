<?php

declare(strict_types=1);

namespace Foodticket\JetConnect\Endpoints;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

trait SentToPosSuccess
{
    /**
     * The estimated delivery time is only used for orders the restaurant delivers itself. An order answered with
     * 202 gets its ETA here: JET Connect discards one sent in the body of that 202 response.
     *
     * @throws RequestException
     * @throws ConnectionException
     */
    public function sentToPosSuccess(
        string $orderId,
        ?string $apiKey = null,
        ?CarbonInterface $estimatedDeliveryTime = null,
    ) {
        $data = [
            'happenedAt' => now()->toIso8601String(),
            'estimatedDeliveryTime' => $estimatedDeliveryTime?->clone()->utc()->toIso8601ZuluString(),
        ];

        $response = $this->request($apiKey)
            ->post(
                "/order/$orderId/sent-to-pos-success",
                array_filter($data)
            );

        if ($response->successful()) {
            return $response->object();
        }

        $response->throw();
    }
}
