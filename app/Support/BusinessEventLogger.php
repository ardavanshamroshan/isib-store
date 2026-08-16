<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Emit structured business-domain events to the Laravel log.
 *
 * Why business events: production support needs an auditable trail of what
 * happened to money/inventory ("order paid?", "delivery failed?") without
 * reading stack traces. These lines are for ops timelines, not debug noise.
 *
 * Why never secrets: logs are copied into tickets, SIEM, backups. Passwords,
 * Apple ID credentials, payment secrets, and HMAC signatures must never appear.
 */
class BusinessEventLogger
{
    /**
     * Dedicated channel so business events stay out of the debug stack.
     */
    public const CHANNEL = 'business';

    /**
     * @param  array<string, scalar|null>  $context
     */
    public function log(string $event, array $context = []): void
    {
        Log::channel(self::CHANNEL)->info($event, array_merge([
            'event' => $event,
        ], $context));
    }
}
