<?php

declare(strict_types=1);

namespace Sendly;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Source of a list-health event. Frozen enum — new values will be
 * added in minor SDK versions, never removed.
 */
final class ListHealthEventSource
{
    public const SEND_FAILURE = 'send_failure';
    public const CARRIER_LOOKUP = 'carrier_lookup';
    public const USER_ACTION = 'user_action';
    public const BULK_MARK_VALID = 'bulk_mark_valid';

    /** @return array<int, string> */
    public static function values(): array
    {
        return [
            self::SEND_FAILURE,
            self::CARRIER_LOOKUP,
            self::USER_ACTION,
            self::BULK_MARK_VALID,
        ];
    }
}

/**
 * Represents a webhook configuration
 */
class Webhook
{
    public const EVENT_MESSAGE_SENT = 'message.sent';
    public const EVENT_MESSAGE_DELIVERED = 'message.delivered';
    public const EVENT_MESSAGE_READ = 'message.read';
    public const EVENT_MESSAGE_FAILED = 'message.failed';
    public const EVENT_MESSAGE_BOUNCED = 'message.bounced';
    public const EVENT_MESSAGE_RETRYING = 'message.retrying';
    public const EVENT_MESSAGE_RECEIVED = 'message.received';
    public const EVENT_MESSAGE_OPT_OUT = 'message.opt_out';
    public const EVENT_MESSAGE_OPT_IN = 'message.opt_in';
    public const EVENT_VERIFICATION_CREATED = 'verification.created';
    public const EVENT_VERIFICATION_DELIVERED = 'verification.delivered';
    public const EVENT_VERIFICATION_VERIFIED = 'verification.verified';
    public const EVENT_VERIFICATION_EXPIRED = 'verification.expired';
    public const EVENT_VERIFICATION_FAILED = 'verification.failed';
    public const EVENT_VERIFICATION_RESENT = 'verification.resent';
    public const EVENT_VERIFICATION_DELIVERY_FAILED = 'verification.delivery_failed';
    public const EVENT_CONVERSATION_CREATED = 'conversation.created';
    public const EVENT_CONVERSATION_UPDATED = 'conversation.updated';
    public const EVENT_DRAFT_CREATED = 'draft.created';
    public const EVENT_DRAFT_APPROVED = 'draft.approved';
    public const EVENT_DRAFT_REJECTED = 'draft.rejected';
    public const EVENT_CONTACT_AUTO_FLAGGED = 'contact.auto_flagged';
    public const EVENT_CONTACT_MARKED_VALID = 'contact.marked_valid';
    public const EVENT_CONTACTS_LOOKUP_COMPLETED = 'contacts.lookup_completed';
    public const EVENT_CONTACTS_BULK_MARKED_VALID = 'contacts.bulk_marked_valid';
    public const EVENT_BRAND_VERIFIED = 'brand.verified';
    public const EVENT_BRAND_FAILED = 'brand.failed';
    public const EVENT_CAMPAIGN_APPROVED = 'campaign.approved';
    public const EVENT_CAMPAIGN_REJECTED = 'campaign.rejected';
    public const EVENT_CAMPAIGN_SUSPENDED = 'campaign.suspended';
    public const EVENT_ASSIGNMENT_CONFIRMED = 'assignment.confirmed';
    public const EVENT_ASSIGNMENT_FAILED = 'assignment.failed';
    public const EVENT_RCS_BRAND_VERIFIED = 'rcs_brand.verified';
    public const EVENT_RCS_BRAND_FAILED = 'rcs_brand.failed';
    public const EVENT_RCS_AGENT_TESTING = 'rcs_agent.testing';
    public const EVENT_RCS_AGENT_LIVE = 'rcs_agent.live';
    public const EVENT_RCS_AGENT_REJECTED = 'rcs_agent.rejected';
    public const EVENT_RCS_AGENT_ACTION_REQUIRED = 'rcs_agent.action_required';
    public const EVENT_PORT_COMPLETED = 'port.completed';
    public const EVENT_PORT_OUT_REQUESTED = 'port_out.requested';
    public const EVENT_PORT_OUT_COMPLETED = 'port_out.completed';
    public const EVENT_PORT_OUT_REJECTED = 'port_out.rejected';
    public const EVENT_PORT_OUT_CANCELLED = 'port_out.cancelled';
    public const EVENT_NUMBER_ACTIVATED = 'number.activated';
    public const EVENT_NUMBER_FAILED = 'number.failed';
    public const EVENT_NUMBER_REQUIREMENTS_REQUIRED = 'number.requirements_required';
    public const EVENT_NUMBER_RELEASED = 'number.released';
    public const EVENT_NUMBER_HEALTH_CHANGED = 'number.health_changed';
    public const EVENT_WHATSAPP_ACCOUNT_CONNECTED = 'whatsapp_account.connected';
    public const EVENT_WHATSAPP_ACCOUNT_FAILED = 'whatsapp_account.failed';
    public const EVENT_WHATSAPP_TEMPLATE_APPROVED = 'whatsapp_template.approved';
    public const EVENT_WHATSAPP_TEMPLATE_REJECTED = 'whatsapp_template.rejected';
    public const EVENT_WHATSAPP_TEMPLATE_PAUSED = 'whatsapp_template.paused';
    public const EVENT_CALL_STARTED = 'call.started';
    public const EVENT_CALL_COMPLETED = 'call.completed';
    public const EVENT_CALL_RECORDING_READY = 'call.recording.ready';
    public const EVENT_CALL_SCHEDULED = 'call.scheduled';
    public const EVENT_CALL_SCHEDULE_CANCELLED = 'call.schedule_cancelled';
    public const EVENT_CALL_FORWARDED = 'call.forwarded';
    public const EVENT_CALL_MISSED = 'call.missed';
    public const EVENT_CALL_VOICEMAIL = 'call.voicemail';
    public const EVENT_CALL_SUMMARIZED = 'call.summarized';
    public const EVENT_CALL_TRANSFERRED = 'call.transferred';
    public const EVENT_CALL_INITIATED = 'call.initiated';
    public const EVENT_CALL_RINGING = 'call.ringing';
    public const EVENT_CALL_NO_ANSWER = 'call.no_answer';
    public const EVENT_CALL_MACHINE_DETECTED = 'call.machine_detected';
    public const EVENT_CALL_TRANSCRIBED = 'call.transcribed';
    public const EVENT_SHORT_CODE_ACTION_REQUIRED = 'short_code.action_required';
    public const EVENT_SHORT_CODE_REJECTED = 'short_code.rejected';
    public const EVENT_SHORT_CODE_FILED = 'short_code.filed';
    public const EVENT_SHORT_CODE_LIVE = 'short_code.live';
    public const EVENT_SHORT_CODE_SUSPENDED = 'short_code.suspended';
    public const EVENT_SHORT_CODE_REACTIVATED = 'short_code.reactivated';
    public const EVENT_SHORT_CODE_CANCELLED = 'short_code.cancelled';
    public const EVENT_SHORT_CODE_PAYMENT_SUCCEEDED = 'short_code.payment_succeeded';
    public const EVENT_SHORT_CODE_PAYMENT_FAILED = 'short_code.payment_failed';

    public const CIRCUIT_STATE_CLOSED = 'closed';
    public const CIRCUIT_STATE_OPEN = 'open';
    public const CIRCUIT_STATE_HALF_OPEN = 'half_open';

    public const MODE_ALL = 'all';
    public const MODE_TEST = 'test';
    public const MODE_LIVE = 'live';

    public readonly string $id;
    public readonly string $url;
    /** @var array<string> */
    public readonly array $events;
    public readonly string $mode;
    public readonly bool $isActive;
    public readonly int $failureCount;
    public readonly string $circuitState;
    public readonly ?string $apiVersion;
    public readonly int $totalDeliveries;
    public readonly int $successfulDeliveries;
    public readonly float $successRate;
    public readonly ?DateTimeImmutable $lastDeliveryAt;
    public readonly DateTimeImmutable $createdAt;
    public readonly DateTimeImmutable $updatedAt;

    /**
     * Create a Webhook from API response data
     *
     * @param array<string, mixed> $data Response data
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? '';
        $this->url = $data['url'] ?? '';
        $this->events = $data['events'] ?? [];
        $this->mode = $data['mode'] ?? self::MODE_ALL;
        $this->isActive = (bool) ($data['is_active'] ?? $data['isActive'] ?? true);
        $this->failureCount = (int) ($data['failure_count'] ?? $data['failureCount'] ?? 0);
        $this->circuitState = $data['circuit_state'] ?? $data['circuitState'] ?? self::CIRCUIT_STATE_CLOSED;
        $this->apiVersion = $data['api_version'] ?? $data['apiVersion'] ?? null;
        $this->totalDeliveries = (int) ($data['total_deliveries'] ?? $data['totalDeliveries'] ?? 0);
        $this->successfulDeliveries = (int) ($data['successful_deliveries'] ?? $data['successfulDeliveries'] ?? 0);
        $this->successRate = (float) ($data['success_rate'] ?? $data['successRate'] ?? 0.0);
        $this->lastDeliveryAt = $this->parseDateTime($data['last_delivery_at'] ?? $data['lastDeliveryAt'] ?? null);
        $this->createdAt = $this->parseDateTime($data['created_at'] ?? $data['createdAt'] ?? null) ?? new DateTimeImmutable();
        $this->updatedAt = $this->parseDateTime($data['updated_at'] ?? $data['updatedAt'] ?? null) ?? new DateTimeImmutable();
    }

    /**
     * Check if webhook is healthy (circuit closed)
     */
    public function isHealthy(): bool
    {
        return $this->isActive && $this->circuitState === self::CIRCUIT_STATE_CLOSED;
    }

    /**
     * Check if circuit breaker is open
     */
    public function isCircuitOpen(): bool
    {
        return $this->circuitState === self::CIRCUIT_STATE_OPEN;
    }

    /**
     * Convert to array
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'events' => $this->events,
            'mode' => $this->mode,
            'is_active' => $this->isActive,
            'failure_count' => $this->failureCount,
            'circuit_state' => $this->circuitState,
            'api_version' => $this->apiVersion,
            'total_deliveries' => $this->totalDeliveries,
            'successful_deliveries' => $this->successfulDeliveries,
            'success_rate' => $this->successRate,
            'last_delivery_at' => $this->lastDeliveryAt?->format(DateTimeInterface::ATOM),
            'created_at' => $this->createdAt->format(DateTimeInterface::ATOM),
            'updated_at' => $this->updatedAt->format(DateTimeInterface::ATOM),
        ];
    }

    /**
     * Parse a datetime string
     */
    private function parseDateTime(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}

/**
 * Response from creating a webhook (includes secret)
 */
class WebhookCreatedResponse
{
    public readonly Webhook $webhook;
    public readonly string $secret;

    /**
     * @param array<string, mixed> $data Response data
     */
    public function __construct(array $data)
    {
        $webhookData = $data['webhook'] ?? $data;
        $this->webhook = new Webhook($webhookData);
        $this->secret = $data['secret'] ?? '';
    }
}

/**
 * Represents a webhook delivery attempt
 */
class WebhookDelivery
{
    public readonly string $id;
    public readonly string $webhookId;
    public readonly string $eventType;
    public readonly int $httpStatus;
    public readonly bool $success;
    public readonly int $attemptNumber;
    public readonly ?string $errorMessage;
    public readonly int $responseTimeMs;
    public readonly DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $data Response data
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? '';
        $this->webhookId = $data['webhook_id'] ?? $data['webhookId'] ?? '';
        $this->eventType = $data['event_type'] ?? $data['eventType'] ?? '';
        $this->httpStatus = (int) ($data['http_status'] ?? $data['httpStatus'] ?? 0);
        $this->success = (bool) ($data['success'] ?? false);
        $this->attemptNumber = (int) ($data['attempt_number'] ?? $data['attemptNumber'] ?? 1);
        $this->errorMessage = $data['error_message'] ?? $data['errorMessage'] ?? null;
        $this->responseTimeMs = (int) ($data['response_time_ms'] ?? $data['responseTimeMs'] ?? 0);
        $this->createdAt = $this->parseDateTime($data['created_at'] ?? $data['createdAt'] ?? null) ?? new DateTimeImmutable();
    }

    /**
     * Parse a datetime string
     */
    private function parseDateTime(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}

/**
 * Result from testing a webhook
 */
class WebhookTestResult
{
    public readonly bool $success;
    /** The HTTP status your endpoint answered the test event with */
    public readonly int $statusCode;
    public readonly int $responseTimeMs;
    public readonly ?string $error;
    /** The API's summary of the test, such as "Test webhook delivered successfully in 123ms" */
    public readonly ?string $message;
    /** The ID of the test delivery, as listDeliveries() reports it */
    public readonly ?string $deliveryId;

    /**
     * @param array<string, mixed> $data Response data
     */
    public function __construct(array $data)
    {
        $delivery = is_array($data['delivery'] ?? null) ? $data['delivery'] : [];
        $this->success = (bool) ($data['success'] ?? false);
        $this->statusCode = (int) ($data['status_code'] ?? $data['statusCode'] ?? $delivery['status_code'] ?? $delivery['statusCode'] ?? 0);
        $this->responseTimeMs = (int) ($data['response_time_ms'] ?? $data['responseTimeMs']
            ?? $delivery['response_time_ms'] ?? $delivery['response_time'] ?? $delivery['responseTimeMs'] ?? 0);
        $this->error = $data['error'] ?? $delivery['error'] ?? null;
        $this->message = $data['message'] ?? null;
        $this->deliveryId = $delivery['delivery_id'] ?? $delivery['id'] ?? null;
    }
}

/**
 * Response from rotating a webhook secret
 */
class WebhookSecretRotation
{
    public readonly string $secret;
    public readonly DateTimeImmutable $rotatedAt;

    /**
     * @param array<string, mixed> $data Response data
     */
    public function __construct(array $data)
    {
        $this->secret = $data['secret'] ?? '';
        $this->rotatedAt = $this->parseDateTime($data['rotated_at'] ?? $data['rotatedAt'] ?? null) ?? new DateTimeImmutable();
    }

    /**
     * Parse a datetime string
     */
    private function parseDateTime(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
