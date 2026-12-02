<?php

declare(strict_types=1);

namespace Sendly\Resources;

use Sendly\Sendly;
use Sendly\Exceptions\ValidationException;

/**
 * Embed resource: short-lived sessions that show Sendly components (a
 * conversation, an inbox, the verification status) inside your own app.
 * Needs the sms:read and sms:send scopes. While embedded components are off
 * for your account, createSession() throws a NotFoundException with the
 * code embed_not_enabled.
 */
class Embed
{
    public const CONVERSATION = 'conversation';
    public const INBOX = 'inbox';
    public const VERIFICATION_STATUS = 'verification-status';
    public const CALL_BUTTON = 'call-button';

    public const EMBED_NOT_ENABLED = 'embed_not_enabled';
    public const ORIGIN_NOT_ALLOWED = 'origin_not_allowed';
    public const EMBED_UNAVAILABLE = 'embed_unavailable';

    private const FIELDS = ['contactPhone', 'workspaceId', 'expiresInMinutes', 'readOnly'];
    private const THEME_FIELDS = ['accentColor', 'appearance', 'radius'];

    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * Create an embed session
     *
     * @param array{
     *     components: array<string>,
     *     allowedOrigins: array<string>,
     *     contactPhone?: string,
     *     workspaceId?: string,
     *     expiresInMinutes?: int,
     *     readOnly?: bool,
     *     theme?: array{accentColor?: string, appearance?: string, radius?: string}
     * } $params
     * @return array<string, mixed> The session, with its token and a URL per component
     * @throws ValidationException If a required field is missing
     */
    public function createSession(array $params): array
    {
        $components = array_values($params['components'] ?? []);
        $origins = array_values($params['allowedOrigins'] ?? []);

        if (empty($components)) {
            throw new ValidationException('At least one component is required');
        }
        if (empty($origins)) {
            throw new ValidationException('At least one allowed origin is required');
        }
        if (in_array(self::CONVERSATION, $components, true) && empty($params['contactPhone'])) {
            throw new ValidationException('contactPhone is required for the conversation component');
        }

        $payload = ['components' => $components, 'allowedOrigins' => $origins];
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $params) && $params[$field] !== null) {
                $payload[$field] = $params[$field];
            }
        }

        $theme = [];
        foreach (self::THEME_FIELDS as $field) {
            if (isset($params['theme'][$field])) {
                $theme[$field] = $params['theme'][$field];
            }
        }
        if (!empty($theme)) {
            $payload['theme'] = $theme;
        }

        return $this->client->post('/embed/sessions', $payload);
    }
}
