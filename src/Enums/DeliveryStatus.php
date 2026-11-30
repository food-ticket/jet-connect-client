<?php

declare(strict_types=1);

namespace Foodticket\JetConnect\Enums;

/**
 * The delivery job status of an order the restaurant delivers with its own couriers.
 * Statuses follow created → assigned → pickedUp → delivered; JET Connect fills in skipped steps.
 */
enum DeliveryStatus: string
{
    case CREATED = 'created';
    case ASSIGNED = 'assigned'; // requires a courierId
    case PICKED_UP = 'pickedUp';
    case DELIVERED = 'delivered';
    case UNASSIGNED = 'unassigned'; // the assigned courier was removed, a new one can be assigned
    case CANCELLED = 'cancelled'; // final
    case REJECTED = 'rejected'; // final
}
