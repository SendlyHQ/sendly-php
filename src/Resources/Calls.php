<?php

declare(strict_types=1);

namespace Sendly\Resources;

use Sendly\Sendly;
use Sendly\Exceptions\ValidationException;

/**
 * Where a call is in its lifecycle, as reported in `status` on a call.
 *
 * `SCHEDULED` is waiting for its `scheduledAt` (see {@see Calls::schedule()});
 * `RINGING` and `ACTIVE` are live; everything else is terminal. `SUSPENDED`
 * can appear on an internal call whose media dropped and may recover.
 */
final class CallStatus
{
    public const SCHEDULED = 'scheduled';
    public const RINGING = 'ringing';
    public const ACTIVE = 'active';
    public const SUSPENDED = 'suspended';
    public const COMPLETED = 'completed';
    public const NO_ANSWER = 'no_answer';
    public const BUSY = 'busy';
    public const CANCELLED = 'cancelled';
    public const DECLINED = 'declined';
    public const FAILED = 'failed';
}

/**
 * Which way a call went, as reported in `direction`.
 */
final class CallDirection
{
    public const INBOUND = 'inbound';
    public const OUTBOUND = 'outbound';
}

/**
 * What kind of call it was, as reported in `kind`: a phone call, or a
 * browser-to-browser call between teammates.
 */
final class CallKind
{
    public const PSTN = 'pstn';
    public const INTERNAL = 'internal';
}

/**
 * Who answered the call, as reported in `handledBy`.
 */
final class CallHandledBy
{
    public const AGENT = 'agent';
    public const DASHBOARD = 'dashboard';
}

/**
 * The billing state of a call, as reported in `billing`. `METERED` while a
 * phone call is in progress and charged per minute, `SETTLED` once it has
 * ended and the charge is final, `UNBILLED` for a call that was never
 * charged (internal calls, and rows from before metering).
 */
final class CallBilling
{
    public const METERED = 'metered';
    public const SETTLED = 'settled';
    public const UNBILLED = 'unbilled';
}

/**
 * The state of a call's recording, as reported in `recordingStatus` on a
 * call (null when there is no recording) and in `status` on
 * {@see Calls::recording()} (`NONE` when there is no recording).
 */
final class CallRecordingStatus
{
    public const NONE = 'none';
    public const RECORDING = 'recording';
    public const READY = 'ready';
    public const FAILED = 'failed';
}

/**
 * The kind of consent the person being called gave, for `consent.type` on
 * {@see Calls::create()}. `PRIOR_EXPRESS_WRITTEN` is written consent, which
 * telemarketing calls with an artificial voice need; `PRIOR_EXPRESS` is
 * consent that was not written, enough for calls that are not telemarketing.
 */
final class CallConsentType
{
    public const PRIOR_EXPRESS_WRITTEN = 'prior_express_written';
    public const PRIOR_EXPRESS = 'prior_express';
}

/**
 * Error codes the calls and voice configuration ({@see Voice}) endpoints
 * respond with. Read them from
 * {@see \Sendly\Exceptions\SendlyException::getApiErrorCode()}.
 */
final class CallErrorCode
{
    public const VOICE_NOT_ENABLED = 'voice_not_enabled';
    public const OUTBOUND_CALLS_NOT_ENABLED = 'outbound_calls_not_enabled';
    public const VOICE_UNAVAILABLE = 'voice_unavailable';
    public const AGENTS_UNAVAILABLE = 'agents_unavailable';
    public const AGENT_REQUIRED = 'agent_required';
    public const CONSENT_REQUIRED = 'consent_required';
    public const AGENT_NOT_FOUND = 'agent_not_found';
    public const AGENT_DISABLED = 'agent_disabled';
    public const AGENT_KIND_UNSUPPORTED = 'agent_kind_unsupported';
    public const BYO_AGENTS_NOT_ENABLED = 'byo_agents_not_enabled';
    public const INVALID_METADATA = 'invalid_metadata';
    public const INVALID_REQUEST = 'invalid_request';
    public const INVALID_NUMBER = 'invalid_number';
    public const FROM_NUMBER_REQUIRED = 'from_number_required';
    public const FROM_NUMBER_NOT_SUPPORTED = 'from_number_not_supported';
    public const NO_VOICE_NUMBER = 'no_voice_number';
    public const NUMBER_NOT_FOUND = 'number_not_found';
    public const DESTINATION_NOT_SUPPORTED = 'destination_not_supported';
    public const E911_REQUIRED = 'e911_required';
    public const INSUFFICIENT_CREDITS = 'insufficient_credits';
    public const LINES_BUSY = 'lines_busy';
    public const DAILY_CALL_LIMIT = 'daily_call_limit';
    public const RATE_LIMIT_EXCEEDED = 'rate_limit_exceeded';
    public const CALL_NOT_FOUND = 'call_not_found';
    public const CALL_NOT_ACTIVE = 'call_not_active';
    public const CALL_NOT_TRANSFERABLE = 'call_not_transferable';
    public const TRANSFER_IN_PROGRESS = 'transfer_in_progress';
    public const TRANSFER_TO_REQUIRED = 'transfer_to_required';
    public const OUTBOUND_NOT_ENABLED = 'outbound_not_enabled';
    public const LIVE_KEY_REQUIRED = 'live_key_required';
    public const FORBIDDEN = 'forbidden';
    public const INSUFFICIENT_PERMISSIONS = 'insufficient_permissions';
    public const INVALID_VOICE_MODE = 'invalid_voice_mode';
    public const INVALID_ADDRESS = 'invalid_address';
    public const E911_NOT_APPLICABLE = 'e911_not_applicable';
    public const AGENT_LIMIT = 'agent_limit';
    public const AGENT_IN_USE = 'agent_in_use';
    public const VOICE_ATTACH_FAILED = 'voice_attach_failed';
    public const CARRIER_REFUSED = 'carrier_refused';
    public const VOICE_INTERNAL_ERROR = 'voice_internal_error';
    public const HUMAN_CALLS_NOT_ENABLED = 'human_calls_not_enabled';
    public const CALL_NOT_JOINABLE = 'call_not_joinable';
    public const CALL_ENDED = 'call_ended';
    public const DO_NOT_CALL = 'do_not_call';
    public const OUTSIDE_CALLING_HOURS = 'outside_calling_hours';
    public const CALL_NOT_SCHEDULED = 'call_not_scheduled';
}

/**
 * Calls resource: phone calls handled by your AI agents.
 *
 * Place an outbound phone call that one of your workspace's AI agents
 * handles, list and inspect calls, hand the caller on an incoming call to
 * another number, end a call early, and fetch a call's recording. Switching voice on for a number, choosing how it answers,
 * registering an emergency address and creating agents are done with
 * {@see Voice} (`$client->voice`) or in the dashboard;
 * `$client->voice->numbers->list()` reports `voiceEnabled`, `voiceMode` and
 * the emergency address on each number so you can find one to call from.
 *
 * Calls are prepaid from your credit balance per started minute: 2 credits
 * a minute outbound plus 8 credits a minute while an AI agent is on the
 * call, so an agent-handled outbound call costs 10 credits a minute.
 * Unanswered calls cost nothing. Destinations are US and Canada.
 *
 * Every call, and the call in every `call.*` webhook, carries `channel`, a
 * {@see CallChannel}: `phone`, `whatsapp` or `browser`. Calls placed here
 * are phone calls; WhatsApp calls are placed from the dashboard or come in
 * from WhatsApp users (see {@see WhatsAppSenders::setCalling()}).
 *
 * Voice is enabled workspace by workspace. Until it is enabled for your
 * account every endpoint here throws `NotFoundException`
 * (`voice_not_enabled`). Reads need an API key with the `calls:read`
 * scope, writes `calls:write`; writes also need a live key (a test key
 * gets 403 `live_key_required`).
 *
 * A call's `agentKind` is the {@see VoiceAgentKind} of the agent that
 * answered (null when no agent handled it). `agentFallback` is true when
 * your own agent could not be reached or dropped, so Sendly said a short
 * line and transferred the caller or took a message. `transfer` is null
 * until the call is transferred, then the latest transfer: `to`, `status`
 * (a {@see CallTransferStatus}) and `failureReason` (a
 * {@see CallTransferFailureReason}, null unless the transfer failed).
 * `scheduledAt` (ISO 8601) is present only on a call placed with
 * {@see Calls::schedule()}, before and after it rings.
 *
 * @phpstan-type CallTranscriptLine array{speaker: string, text: string, atMs: int}
 * @phpstan-type CallTransfer array{to: string, status: string, failureReason: ?string}
 * @phpstan-type CallConnect array{type: string, number: ?string, answeredAt: ?string}
 * @phpstan-type CallJoin array{token: string, url: string, expiresAt: string}
 * @phpstan-type Call array{id: string, object: string, kind: string, channel: string, direction: string, status: string, handledBy: string, agentId: ?string, from: ?string, to: ?string, callerName: ?string, calleeName: ?string, startedAt: string, answeredAt: ?string, endedAt: ?string, durationSecs: int, creditsCharged: int, billing: string, hangupClass: ?string, endReason?: ?string, sipCode?: ?int, agentKind: ?string, agentFallback: bool, transfer: ?CallTransfer, recordingStatus: ?string, metadata: array<string, string>, transcript?: array<int, CallTranscriptLine>, connect?: CallConnect, scheduledAt?: string}
 * @phpstan-type HumanCall array{id: string, object: string, kind: string, channel: string, direction: string, status: string, handledBy: string, agentId: ?string, from: ?string, to: ?string, callerName: ?string, calleeName: ?string, startedAt: string, answeredAt: ?string, endedAt: ?string, durationSecs: int, creditsCharged: int, billing: string, hangupClass: ?string, endReason?: ?string, sipCode?: ?int, agentKind: ?string, agentFallback: bool, transfer: ?CallTransfer, recordingStatus: ?string, metadata: array<string, string>, connect: CallConnect, join: ?CallJoin, scheduledAt?: string}
 * @phpstan-type CallPagination array{total: int, limit: int, offset: int, hasMore: bool}
 * @phpstan-type CallRecording array{callId: string, status: string, url: ?string, expiresAt: ?string, contentType: ?string}
 *
 * @see https://sendly.live/docs/voice
 */
class Calls
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * Place a phone call that one of your AI agents handles.
     *
     * The call is returned while it is still ringing (`status` `ringing`,
     * `handledBy` `agent`, `creditsCharged` 0). Poll {@see get()} or
     * subscribe to the `call.started` and `call.completed` webhooks to
     * follow it. `to` must be a US or Canadian number in E.164 format.
     * `from` is optional when exactly one of your numbers is voice-enabled
     * and required (400 `from_number_required`) when more are; calls can only
     * be placed from a US or Canadian number (400 `from_number_not_supported`
     * otherwise). `context` is
     * appended to the agent's instructions for this call only and is not
     * echoed back. `metadata` is stored and returned on every read and in
     * every `call.*` webhook: up to 20 keys of 1 to 40 characters matching
     * `^[A-Za-z0-9_.:-]+$`, with string values up to 500 characters.
     *
     * `consent` is required, because an AI agent (Sendly's or your own)
     * handles every call placed over the API: your attestation that the
     * person agreed to be called, with `type` (see {@see CallConsentType}),
     * `capturedAt` (ISO 8601, not in the future) and optional `source` (up
     * to 500 characters, such as a form URL or CRM record id). It is stored
     * with the call; without it the API responds 400 `consent_required`.
     *
     * Refusals you should handle: 402 `insufficient_credits` (the balance
     * cannot cover one minute at the agent rate; `InsufficientCreditsException`),
     * 428 `e911_required` (register an emergency address for the number
     * first with {@see VoiceNumbers::registerEmergencyAddress()}), 409 `lines_busy` (every line is in use; the
     * client throws at once rather than retrying, so try again in a moment)
     * and 429 `daily_call_limit`. An agent whose `kind` is `sip` or
     * `websocket` answers incoming calls only and gets 409
     * `agent_kind_unsupported`; a `custom_llm` agent can place calls. See
     * {@see CallErrorCode} for the full set.
     *
     * Requires a live API key with the `calls:write` scope. The POST
     * carries an `Idempotency-Key`; pass your own to make a retry from
     * another process return the call placed the first time instead of
     * dialling again.
     *
     * @param array{to: string, agentId: string, consent: array{type: string, capturedAt: string, source?: string}, from?: string, context?: string, metadata?: array<string, string>} $params
     *   `to`, `agentId` and `consent` are required.
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters). Overrides the auto-generated per-request key.
     * @return Call The new call, `status` `ringing`.
     * @throws ValidationException If `to`, `agentId` or `consent` (with
     *   `type` and `capturedAt`) is missing.
     */
    public function create(array $params, ?string $idempotencyKey = null): array
    {
        if (empty($params['to'])) {
            throw new ValidationException('to is required');
        }
        if (empty($params['agentId'])) {
            throw new ValidationException('agentId is required');
        }
        $consent = $params['consent'] ?? null;
        if (!is_array($consent) || empty($consent['type']) || empty($consent['capturedAt'])) {
            throw new ValidationException('consent with type and capturedAt is required');
        }

        $body = array_filter([
            'to' => $params['to'],
            'agentId' => $params['agentId'],
            'consent' => array_filter([
                'type' => $consent['type'],
                'capturedAt' => $consent['capturedAt'],
                'source' => $consent['source'] ?? null,
            ], fn($v) => $v !== null),
            'from' => $params['from'] ?? null,
            'context' => $params['context'] ?? null,
            'metadata' => !empty($params['metadata']) ? $params['metadata'] : null,
        ], fn($v) => $v !== null);

        return $this->client->post('/calls', $body, $idempotencyKey);
    }

    /**
     * Place a call that a person takes instead of an AI agent.
     *
     * `connect` says how you join it: `['type' => 'browser']` returns the
     * call with `join` (`token`, `url`, `expiresAt`), a ten-minute token for
     * the Sendly calling client in your own web app;
     * `['type' => 'phone', 'number' => '+1...']` has Sendly ring that phone
     * first and dial `to` once it picks up. An optional `name` (1 to 100
     * characters) is shown as the caller. The same calling hours (8am to
     * 9pm in the recipient's local time), do-not-call list, lines and daily
     * minutes apply as for any call, `consent` is optional, and the call is
     * charged at the phone call rate.
     * Ringing your phone first uses two lines, so that call costs twice the
     * rate from the moment the lead answers, and counts as two lines and
     * twice its minutes toward the daily limit.
     * `record` defaults to the workspace
     * setting; nothing announces the recording, so tell the other person.
     *
     * Click-to-call is switched on workspace by workspace; until then this
     * throws `NotFoundException` (`human_calls_not_enabled`). Other refusals:
     * 409 `do_not_call` or `lines_busy`, 422 `outside_calling_hours`, 428
     * `e911_required`. Requires a live API key with the `calls:write` scope.
     *
     * @param array{to: string, connect: array{type: string, number?: string, name?: string}, from?: string, record?: bool, maxDurationSecs?: int, consent?: array{type: string, capturedAt: string, source?: string}, metadata?: array<string, string>} $params
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters). Overrides the auto-generated per-request key.
     * @return HumanCall The new call, `status` `ringing`.
     * @throws ValidationException If `to` or `connect` is missing or malformed.
     */
    public function clickToCall(array $params, ?string $idempotencyKey = null): array
    {
        if (empty($params['to'])) {
            throw new ValidationException('to is required');
        }
        $connect = $params['connect'] ?? null;
        $type = is_array($connect) ? ($connect['type'] ?? null) : null;
        if ($type !== CallConnectType::BROWSER && $type !== CallConnectType::PHONE) {
            throw new ValidationException('connect type must be browser or phone');
        }
        if ($type === CallConnectType::PHONE && empty($connect['number'])) {
            throw new ValidationException('connect number is required for a phone connect');
        }

        $consent = $params['consent'] ?? null;
        $body = array_filter([
            'to' => $params['to'],
            'connect' => array_filter([
                'type' => $type,
                'number' => $type === CallConnectType::PHONE ? $connect['number'] : null,
                'name' => $connect['name'] ?? null,
            ], fn($v) => $v !== null),
            'from' => $params['from'] ?? null,
            'record' => $params['record'] ?? null,
            'maxDurationSecs' => $params['maxDurationSecs'] ?? null,
            'consent' => is_array($consent) ? array_filter([
                'type' => $consent['type'] ?? null,
                'capturedAt' => $consent['capturedAt'] ?? null,
                'source' => $consent['source'] ?? null,
            ], fn($v) => $v !== null) : null,
            'metadata' => !empty($params['metadata']) ? $params['metadata'] : null,
        ], fn($v) => $v !== null);

        return $this->client->post('/calls', $body, $idempotencyKey);
    }

    /**
     * Schedule a call that rings your phone first, then dials `to` once you
     * pick up, at `scheduledAt`.
     *
     * `scheduledAt` is an ISO 8601 timestamp with a time zone, 2 minutes to
     * 30 days ahead, and both numbers must be inside calling hours (8am to
     * 9pm local) then. `connect` is `['type' => 'phone', 'number' => '+1...']`
     * with an optional `name`. With `remindBySms` true, Sendly texts your
     * phone a reminder from the `from` number when it doesn't pick up at the
     * scheduled time (only when that number can text yours; charged like any
     * SMS).
     *
     * The call is returned with `status` `scheduled` and `join` null, and
     * nothing is dialled until then. At that time every check runs again
     * (calling hours, do-not-call list, credits, lines and daily minutes);
     * one that fails ends the call `failed` or `cancelled` with a
     * `hangupClass` naming it (`outside_calling_hours`, `do_not_call`,
     * `insufficient_credits`, `lines_busy`, `daily_call_limit`,
     * `calls_not_enabled`), and it is not retried. It is also cancelled
     * (`account_suspended`, `key_revoked`, `member_removed` or
     * `permission_removed`) when by then the account or workspace is
     * suspended, the API key that scheduled it was revoked or expired, the
     * person who scheduled it has left the workspace, or that person's role
     * or that key no longer allows `calls:write`. Like any call that rings your phone first, it uses two
     * lines and costs twice the phone call rate from the moment `to` answers.
     *
     * Refusals: 400 `invalid_request` (a bad `scheduledAt` or
     * `remindBySms`), 404 `human_calls_not_enabled`, 422
     * `outside_calling_hours`, 503 `voice_unavailable`, and the same as
     * {@see clickToCall()}. Requires a live API key with the `calls:write`
     * scope.
     *
     * @param array{to: string, connect: array{type: string, number: string, name?: string}, scheduledAt: string, remindBySms?: bool, from?: string, record?: bool, maxDurationSecs?: int, consent?: array{type: string, capturedAt: string, source?: string}, metadata?: array<string, string>} $params
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters). Overrides the auto-generated per-request key.
     * @return HumanCall The new call, `status` `scheduled`.
     * @throws ValidationException If `to`, `connect` (type `phone` with a
     *   `number`) or `scheduledAt` is missing or malformed.
     */
    public function schedule(array $params, ?string $idempotencyKey = null): array
    {
        if (empty($params['to'])) {
            throw new ValidationException('to is required');
        }
        $connect = $params['connect'] ?? null;
        if (!is_array($connect) || ($connect['type'] ?? null) !== CallConnectType::PHONE || empty($connect['number'])) {
            throw new ValidationException('connect must be a phone connect with a number for a scheduled call');
        }
        if (empty($params['scheduledAt']) || !is_string($params['scheduledAt'])) {
            throw new ValidationException('scheduledAt is required');
        }

        $consent = $params['consent'] ?? null;
        $body = array_filter([
            'to' => $params['to'],
            'connect' => array_filter([
                'type' => CallConnectType::PHONE,
                'number' => $connect['number'],
                'name' => $connect['name'] ?? null,
            ], fn($v) => $v !== null),
            'scheduledAt' => $params['scheduledAt'],
            'remindBySms' => $params['remindBySms'] ?? null,
            'from' => $params['from'] ?? null,
            'record' => $params['record'] ?? null,
            'maxDurationSecs' => $params['maxDurationSecs'] ?? null,
            'consent' => is_array($consent) ? array_filter([
                'type' => $consent['type'] ?? null,
                'capturedAt' => $consent['capturedAt'] ?? null,
                'source' => $consent['source'] ?? null,
            ], fn($v) => $v !== null) : null,
            'metadata' => !empty($params['metadata']) ? $params['metadata'] : null,
        ], fn($v) => $v !== null);

        return $this->client->post('/calls', $body, $idempotencyKey);
    }

    /**
     * Cancel a scheduled call before it rings. It becomes `cancelled` with
     * `hangupClass` `schedule_cancelled`; cancelling it again returns it as
     * it is.
     *
     * Refusals: 404 `call_not_found` and 409 `call_not_scheduled` (the call
     * has already rung or ended). Requires a live API key with the
     * `calls:write` scope.
     *
     * @param string $id Call ID
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters). Overrides the auto-generated per-request key.
     * @return Call The cancelled call.
     * @throws ValidationException If ID is empty.
     */
    public function cancel(string $id, ?string $idempotencyKey = null): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        return $this->client->post('/calls/' . rawurlencode($id) . '/cancel', [], $idempotencyKey);
    }

    /**
     * Move a scheduled call to a new time, while it is still `scheduled`.
     *
     * `scheduledAt` is an ISO 8601 timestamp with a time zone, 2 minutes to
     * 30 days ahead, and both numbers must be inside calling hours then.
     * Refusals: 400 `invalid_request`, 404 `call_not_found`, 409
     * `call_not_scheduled` (the call has already rung or ended), 422
     * `outside_calling_hours` and 503 `voice_unavailable`. Requires a live
     * API key with the `calls:write` scope.
     *
     * @param string $id Call ID
     * @param string $scheduledAt The new time (ISO 8601 with a time zone)
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters).
     * @return Call The call, still `scheduled`, with the new `scheduledAt`.
     * @throws ValidationException If ID or `scheduledAt` is empty.
     */
    public function reschedule(string $id, string $scheduledAt, ?string $idempotencyKey = null): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }
        if (trim($scheduledAt) === '') {
            throw new ValidationException('scheduledAt is required');
        }

        return $this->client->requestIdempotent('PATCH', '/calls/' . rawurlencode($id), ['scheduledAt' => $scheduledAt], $idempotencyKey);
    }

    /**
     * Get a new join token for a call placed with connect type `browser`,
     * for a browser that didn't join before its token expired. Once a browser has joined, leaving ends the call. Each token lets
     * one browser join this call only and stops working after ten minutes.
     *
     * Refusals: 409 `call_not_joinable` (not placed with connect type
     * `browser`) and 409 `call_ended`. Requires a live API key with the
     * `calls:write` scope.
     *
     * @param string $id Call ID
     * @return HumanCall The call, with a new `join`.
     * @throws ValidationException If ID is empty.
     */
    public function joinToken(string $id): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        return $this->client->post('/calls/' . rawurlencode($id) . '/token', []);
    }

    /**
     * List your workspace's calls, newest first.
     *
     * Live calls are reconciled before they are returned, so a ring past
     * its deadline reads as `no_answer`. `to` and `from` filter by exact
     * E.164 match. `pagination.hasMore` is true when a further page exists
     * at `offset + limit`.
     *
     * Requires an API key with the `calls:read` scope.
     *
     * @param array{limit?: int, offset?: int, status?: string, direction?: string, kind?: string, agentId?: string, agentKind?: string, to?: string, from?: string} $options
     *   `limit` is 1 to 100 (default 50), `offset` 0 or more (default 0);
     *   `status` is a {@see CallStatus}, `direction` a {@see CallDirection},
     *   `kind` a {@see CallKind}, `agentKind` a {@see VoiceAgentKind} (only
     *   calls answered by that kind of agent; calls from before agent kinds
     *   existed count as `sendly`).
     * @return array{data: array<int, Call>, pagination: CallPagination}
     */
    public function list(array $options = []): array
    {
        $params = array_filter([
            'limit' => $options['limit'] ?? null,
            'offset' => $options['offset'] ?? null,
            'status' => $options['status'] ?? null,
            'direction' => $options['direction'] ?? null,
            'kind' => $options['kind'] ?? null,
            'agentId' => $options['agentId'] ?? null,
            'agentKind' => $options['agentKind'] ?? null,
            'to' => $options['to'] ?? null,
            'from' => $options['from'] ?? null,
        ], fn($v) => $v !== null);

        return $this->client->get('/calls', $params);
    }

    /**
     * Fetch one call.
     *
     * Agent-handled calls also carry `transcript`, an array of
     * `{speaker, text, atMs}` lines where `speaker` is `caller` or `agent`
     * (empty when nothing was said). The key is absent on calls the team
     * answered. A call in another workspace throws `NotFoundException`
     * (`call_not_found`).
     *
     * Requires an API key with the `calls:read` scope.
     *
     * @param string $id Call ID
     * @return Call
     * @throws ValidationException If ID is empty.
     */
    public function get(string $id): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        return $this->client->get('/calls/' . rawurlencode($id));
    }

    /**
     * End a call.
     *
     * A ringing call becomes `cancelled` (`hangupClass` `caller_cancelled`)
     * and the callee stops ringing; an active call becomes `completed`
     * (`hangupClass` `normal`). Hanging up a call that has already ended
     * returns it unchanged rather than failing.
     *
     * Requires a live API key with the `calls:write` scope.
     *
     * @param string $id Call ID
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters). Overrides the auto-generated per-request key.
     * @return Call The call after the hangup.
     * @throws ValidationException If ID is empty.
     */
    public function hangup(string $id, ?string $idempotencyKey = null): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        return $this->client->post('/calls/' . rawurlencode($id) . '/hangup', [], $idempotencyKey);
    }

    /**
     * Transfer the caller on an incoming phone call to another number,
     * whatever kind of agent is on the call.
     *
     * `to` is a US or Canadian number in E.164 format that is not
     * premium-rate, not the number the caller dialled and not a number the
     * agent answers. Left out (or null), the caller goes to the agent's
     * transfer number (`tools.transferTo`); any other number needs calling
     * out switched on for the workspace. The call is returned at once (202)
     * with `transfer.status` `pending`. Follow the outcome with
     * {@see get()} (`transfer.status`): once the caller is handed over the
     * call ends `completed` with `hangupClass` `transferred`, and a failed
     * transfer leaves the caller on the call.
     *
     * Refusals you should handle: 400 `invalid_request` (a `to` that breaks
     * the rules above) and 400 `transfer_to_required` (no `to` and the agent
     * has no transfer number), both `ValidationException`; 402
     * `insufficient_credits` (`InsufficientCreditsException`; the workspace
     * has no credits left); 403 `outbound_not_enabled` (`to` is not the
     * agent's transfer number and calling out is off); 404 `call_not_found`;
     * 409 `call_not_active` (the call is not in progress),
     * `call_not_transferable` (not an incoming phone call) and
     * `transfer_in_progress` (a transfer is under way, or the call has had 3
     * transfer attempts).
     *
     * Requires a live API key with the `calls:write` scope.
     *
     * @param string $id Call ID
     * @param string|null $to Number to transfer the caller to, in E.164
     *   format. Null uses the agent's transfer number.
     * @param string|null $idempotencyKey Idempotency key (1-255 printable
     *   ASCII characters). Overrides the auto-generated per-request key.
     * @return Call The call, `transfer.status` `pending`.
     * @throws ValidationException If ID is empty.
     */
    public function transfer(string $id, ?string $to = null, ?string $idempotencyKey = null): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        $body = $to !== null ? ['to' => $to] : [];

        return $this->client->post('/calls/' . rawurlencode($id) . '/transfer', $body, $idempotencyKey);
    }

    /**
     * Fetch a call's recording.
     *
     * `status` is a {@see CallRecordingStatus}: `none` when the call has no
     * recording (recording switched off, or the call was never answered),
     * `recording` while the call runs, `ready` or `failed` afterwards. `url`
     * and `expiresAt` are set only when `status` is `ready`; the URL is
     * signed and valid for five minutes, so fetch it when you need it
     * rather than storing it. Recordings are Ogg/Opus (`contentType`
     * `audio/ogg`); agent-handled calls are recorded in stereo with the
     * agent on the left channel and the other party on the right.
     *
     * Requires an API key with the `calls:read` scope.
     *
     * @param string $id Call ID
     * @return CallRecording
     * @throws ValidationException If ID is empty.
     */
    public function recording(string $id): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        return $this->client->get('/calls/' . rawurlencode($id) . '/recording');
    }

    /**
     * Fetch a call's AI notes (preview).
     *
     * Notes are written shortly after an answered agent call ends, once call
     * summaries are switched on with {@see VoiceCallSummaries::update()}.
     * `status` is `none`, `pending`, `ready`, `failed` or `skipped`; the text
     * fields (`summary`, `callerIntent`, `outcome`, `nextSteps`,
     * `sentiment`, `followUpAt`) are set only when `ready`. Until the
     * preview is on, the API answers 404 `call_summaries_not_enabled`.
     *
     * Requires an API key with the `calls:read` scope.
     *
     * @param string $id Call ID
     * @return array{object: string, callId: string, status: string, summary: ?string, callerIntent: ?string, outcome: ?string, nextSteps: array<int, string>, sentiment: ?string, followUpAt: ?string, failureReason: ?string, completedAt: ?string}
     * @throws ValidationException If ID is empty.
     */
    public function summary(string $id): array
    {
        if (empty($id)) {
            throw new ValidationException('Call ID is required');
        }

        return $this->client->get('/calls/' . rawurlencode($id) . '/summary');
    }
}
