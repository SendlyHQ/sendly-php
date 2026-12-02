<?php

declare(strict_types=1);

namespace Sendly\Resources;

use Sendly\Sendly;
use Sendly\Exceptions\ValidationException;

class EnterpriseWorkspaces
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * @param array{name: string, description?: string} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function create(array $options): array
    {
        if (empty($options['name'])) {
            throw new ValidationException('Workspace name is required');
        }

        $payload = ['name' => $options['name']];
        if (isset($options['description'])) {
            $payload['description'] = $options['description'];
        }

        return $this->client->post('/enterprise/workspaces', $payload);
    }

    /**
     * List the workspaces the key's owner owns, newest first.
     *
     * @param array{limit?: int, page?: int, search?: string, status?: string, verification?: string, sort?: string, compact?: bool, tags?: string|array<int, string>} $options
     *   Filters and paging, each left out when absent. `limit` is the page
     *   size (up to 100, default 50) and `page` starts at 1. `search` matches
     *   names, ignoring case. `status` and `verification` keep workspaces
     *   with that status (`all`, the default, keeps every one;
     *   `verification` `unverified` keeps those without a verification).
     *   `sort` is `created_desc` (the default), `created_asc`, `name_asc`,
     *   `name_desc`, `credits_desc` or `credits_asc`. `tags` keeps
     *   workspaces with at least one of these tag ids. `compact` true
     *   returns every workspace's id, name and balance instead, ignoring the
     *   filters and paging.
     * @return array<string, mixed> `workspaces` with the page's totals, or the compact list.
     */
    public function list(array $options = []): array
    {
        $params = [];
        foreach (['limit', 'page', 'search', 'status', 'verification', 'sort'] as $key) {
            if (isset($options[$key])) {
                $params[$key] = $options[$key];
            }
        }
        if (isset($options['tags'])) {
            $params['tags'] = is_array($options['tags']) ? implode(',', $options['tags']) : $options['tags'];
        }
        if (($options['compact'] ?? false) === true) {
            $params['compact'] = 'true';
        }

        return $this->client->get('/enterprise/workspaces', $params);
    }

    /**
     * @param string $workspaceId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function get(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId));
    }

    /**
     * @param string $workspaceId
     * @return bool
     * @throws ValidationException
     */
    public function delete(string $workspaceId): bool
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        $this->client->delete("/enterprise/workspaces/" . rawurlencode($workspaceId));
        return true;
    }

    /**
     * Submit (or resubmit) a verification for an enterprise workspace.
     *
     * Partial-update friendly (May 2026): for resubmit on an existing
     * workspace, you only need to send the fields you want to change —
     * everything else is preserved from the existing record. Hosted page
     * URLs (/biz/, /opt-in/, /legal/) generated during provision are
     * auto-preserved.
     *
     * For sole proprietors, leave `brn`, `brnType`, `brnCountry` unset —
     * the server strips them before forwarding to the carrier.
     *
     * Accepts an associative array of camelCase fields:
     *   businessName, doingBusinessAs, website, entityType,
     *   address: {street, city, state, zip, country},
     *   contact: {firstName, lastName, email, phone},
     *   brn, brnType, brnCountry,
     *   useCase, useCaseSummary, sampleMessages, optInWorkflow,
     *   optInImageUrls, monthlyVolume, additionalInformation,
     *   ageGatedContent (bool), isvReseller, privacyUrl, termsUrl
     *
     * Null values are filtered out before sending so partial updates work
     * cleanly.
     *
     * @param string $workspaceId
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function submitVerification(string $workspaceId, array $data): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        $payload = [];
        foreach ($data as $key => $value) {
            if ($value !== null) {
                $payload[$key] = $value;
            }
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/verification/submit", $payload);
    }

    /**
     * Convenience alias for resubmits. Identical to submitVerification but
     * reads more naturally when you only want to update a few fields after
     * a rejection.
     *
     *   $sendly->enterprise->workspaces->resubmitVerification($workspaceId, [
     *       'contact' => ['email' => 'new@email.com'],
     *   ]);
     *
     * @param string $workspaceId
     * @param array<string, mixed> $partialUpdates
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function resubmitVerification(string $workspaceId, array $partialUpdates): array
    {
        return $this->submitVerification($workspaceId, $partialUpdates);
    }

    /**
     * Give a workspace the verification of another workspace you own.
     *
     * By default the workspace shares the source workspace's toll-free
     * number. With `purchaseNewNumber` true, only the verification details
     * are copied and the workspace is ordered its own toll-free number. The
     * result then carries `newNumber` true even when no number could be
     * ordered; `tollFreeNumber` is null in that case.
     *
     * @param string $workspaceId
     * @param array{sourceWorkspaceId: string, purchaseNewNumber?: bool} $options
     * @return array<string, mixed> `verificationId`, `status`, `type`, `tollFreeNumber`,
     *   `inheritedFrom`, and `newNumber` whenever `purchaseNewNumber` was requested
     * @throws ValidationException
     */
    public function inheritVerification(string $workspaceId, array $options): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($options['sourceWorkspaceId'])) {
            throw new ValidationException('Source workspace ID is required');
        }

        $payload = ['source_workspace_id' => $options['sourceWorkspaceId']];
        if (array_key_exists('purchaseNewNumber', $options)) {
            $payload['purchaseNewNumber'] = (bool) $options['purchaseNewNumber'];
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/verification/inherit", $payload);
    }

    /**
     * @param string $workspaceId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function getVerification(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/verification");
    }

    /**
     * @param string $workspaceId
     * @param array{sourceWorkspaceId: string, amount: int} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function transferCredits(string $workspaceId, array $options): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($options['sourceWorkspaceId'])) {
            throw new ValidationException('Source workspace ID is required');
        }

        if (!isset($options['amount']) || $options['amount'] <= 0) {
            throw new ValidationException('Amount must be a positive number');
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/transfer-credits", [
            'source_workspace_id' => $options['sourceWorkspaceId'],
            'amount' => $options['amount'],
        ]);
    }

    /**
     * @param string $workspaceId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function getCredits(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/credits");
    }

    /**
     * @param string $workspaceId
     * @param array{name?: string, type?: string} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function createKey(string $workspaceId, array $options = []): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        $payload = [];
        if (isset($options['name'])) {
            $payload['name'] = $options['name'];
        }
        if (isset($options['type'])) {
            $payload['type'] = $options['type'];
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/keys", $payload);
    }

    /**
     * @param string $workspaceId
     * @return array<array<string, mixed>>
     * @throws ValidationException
     */
    public function listKeys(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        $response = $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/keys");
        $keys = $response['keys'] ?? $response['data'] ?? $response;

        if (!is_array($keys)) {
            return [];
        }

        return $keys;
    }

    /**
     * @param string $workspaceId
     * @param string $keyId
     * @return bool
     * @throws ValidationException
     */
    public function revokeKey(string $workspaceId, string $keyId): bool
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($keyId)) {
            throw new ValidationException('Key ID is required');
        }

        $this->client->delete("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/keys/" . rawurlencode($keyId));
        return true;
    }

    /**
     * @param string $workspaceId
     * @return array<array<string, mixed>>
     * @throws ValidationException
     */
    public function listOptInPages(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/opt-in-pages");
    }

    /**
     * @param string $workspaceId
     * @param array{businessName: string, useCase?: string, useCaseSummary?: string, sampleMessages?: array<string>} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function createOptInPage(string $workspaceId, array $options): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($options['businessName'])) {
            throw new ValidationException('Business name is required');
        }

        $payload = ['businessName' => $options['businessName']];
        if (isset($options['useCase'])) {
            $payload['useCase'] = $options['useCase'];
        }
        if (isset($options['useCaseSummary'])) {
            $payload['useCaseSummary'] = $options['useCaseSummary'];
        }
        if (isset($options['sampleMessages'])) {
            $payload['sampleMessages'] = $options['sampleMessages'];
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/opt-in-pages", $payload);
    }

    /**
     * @param string $workspaceId
     * @param string $pageId
     * @param array{logoUrl?: string, headerColor?: string, buttonColor?: string, customHeadline?: string, customBenefits?: array<string>} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function updateOptInPage(string $workspaceId, string $pageId, array $options): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($pageId)) {
            throw new ValidationException('Page ID is required');
        }

        $payload = [];
        if (isset($options['logoUrl'])) {
            $payload['logoUrl'] = $options['logoUrl'];
        }
        if (isset($options['headerColor'])) {
            $payload['headerColor'] = $options['headerColor'];
        }
        if (isset($options['buttonColor'])) {
            $payload['buttonColor'] = $options['buttonColor'];
        }
        if (isset($options['customHeadline'])) {
            $payload['customHeadline'] = $options['customHeadline'];
        }
        if (isset($options['customBenefits'])) {
            $payload['customBenefits'] = $options['customBenefits'];
        }

        return $this->client->patch("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/opt-in-pages/" . rawurlencode($pageId), $payload);
    }

    /**
     * @param string $workspaceId
     * @param string $pageId
     * @return bool
     * @throws ValidationException
     */
    public function deleteOptInPage(string $workspaceId, string $pageId): bool
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($pageId)) {
            throw new ValidationException('Page ID is required');
        }

        $this->client->delete("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/opt-in-pages/" . rawurlencode($pageId));
        return true;
    }

    /**
     * @param string $workspaceId
     * @param array{url: string, events?: array<string>, description?: string} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function setWebhook(string $workspaceId, array $options): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($options['url'])) {
            throw new ValidationException('Webhook URL is required');
        }

        $payload = ['url' => $options['url']];
        if (isset($options['events'])) {
            $payload['events'] = $options['events'];
        }
        if (isset($options['description'])) {
            $payload['description'] = $options['description'];
        }

        return $this->client->put("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/webhooks", $payload);
    }

    /**
     * @param string $workspaceId
     * @return array<array<string, mixed>>
     * @throws ValidationException
     */
    public function listWebhooks(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/webhooks");
    }

    /**
     * @param string $workspaceId
     * @param string|null $webhookId
     * @return bool
     * @throws ValidationException
     */
    public function deleteWebhooks(string $workspaceId, ?string $webhookId = null): bool
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        $path = "/enterprise/workspaces/" . rawurlencode($workspaceId) . "/webhooks";
        if ($webhookId !== null) {
            $path .= '?' . http_build_query(['webhookId' => $webhookId]);
        }

        $this->client->delete($path);
        return true;
    }

    /**
     * @param string $workspaceId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function testWebhook(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/webhooks/test");
    }

    /**
     * @param string $workspaceId
     * @param string|null $reason
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function suspend(string $workspaceId, ?string $reason = null): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        $payload = [];
        if ($reason !== null) {
            $payload['reason'] = $reason;
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/suspend", $payload);
    }

    /**
     * @param string $workspaceId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function resume(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/resume");
    }

    /**
     * @param array<array<string, mixed>> $workspaces
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function provisionBulk(array $workspaces): array
    {
        if (empty($workspaces)) {
            throw new ValidationException('Workspaces array is required');
        }

        if (count($workspaces) > 100) {
            throw new ValidationException('Maximum 100 workspaces per bulk provision');
        }

        return $this->client->post('/enterprise/workspaces/provision/bulk', [
            'workspaces' => $workspaces,
        ]);
    }

    /**
     * @param string $workspaceId
     * @param string $pageId
     * @param string $domain
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function setCustomDomain(string $workspaceId, string $pageId, string $domain): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($pageId)) {
            throw new ValidationException('Page ID is required');
        }

        if (empty($domain)) {
            throw new ValidationException('Domain is required');
        }

        return $this->client->put("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/pages/" . rawurlencode($pageId) . "/domain", [
            'domain' => $domain,
        ]);
    }

    /**
     * @param string $workspaceId
     * @param array{email: string, role: string} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function sendInvitation(string $workspaceId, array $options): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($options['email'])) {
            throw new ValidationException('Email is required');
        }

        if (empty($options['role'])) {
            throw new ValidationException('Role is required');
        }

        return $this->client->post("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/invitations", [
            'email' => $options['email'],
            'role' => $options['role'],
        ]);
    }

    /**
     * @param string $workspaceId
     * @return array<array<string, mixed>>
     * @throws ValidationException
     */
    public function listInvitations(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/invitations");
    }

    /**
     * @param string $workspaceId
     * @param string $inviteId
     * @return bool
     * @throws ValidationException
     */
    public function cancelInvitation(string $workspaceId, string $inviteId): bool
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        if (empty($inviteId)) {
            throw new ValidationException('Invitation ID is required');
        }

        $this->client->delete("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/invitations/" . rawurlencode($inviteId));
        return true;
    }

    /**
     * @param string $workspaceId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function getQuota(string $workspaceId): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->get("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/quota");
    }

    /**
     * @param string $workspaceId
     * @param int|null $monthlyMessageQuota
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function setQuota(string $workspaceId, ?int $monthlyMessageQuota): array
    {
        if (empty($workspaceId)) {
            throw new ValidationException('Workspace ID is required');
        }

        return $this->client->put("/enterprise/workspaces/" . rawurlencode($workspaceId) . "/quota", [
            'monthlyMessageQuota' => $monthlyMessageQuota,
        ]);
    }
}

class EnterpriseWebhooks
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * @param array{url: string} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function set(array $options): array
    {
        if (empty($options['url'])) {
            throw new ValidationException('Webhook URL is required');
        }

        return $this->client->post('/enterprise/webhooks', [
            'url' => $options['url'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return $this->client->get('/enterprise/webhooks');
    }

    /**
     * @return bool
     */
    public function delete(): bool
    {
        $this->client->delete('/enterprise/webhooks');
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function test(): array
    {
        return $this->client->post('/enterprise/webhooks/test');
    }

    /**
     * @return array<string, mixed>
     */
    public function rotateSecret(): array
    {
        return $this->client->post('/enterprise/webhooks/rotate-secret');
    }
}

class EnterpriseAnalytics
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        return $this->client->get('/enterprise/analytics/overview');
    }

    /**
     * @param array{period?: string, workspaceId?: string} $options
     * @return array<string, mixed>
     */
    public function messages(array $options = []): array
    {
        $params = array_filter([
            'period' => $options['period'] ?? null,
            'workspaceId' => $options['workspaceId'] ?? null,
        ], fn($v) => $v !== null);

        return $this->client->get('/enterprise/analytics/messages', $params);
    }

    /**
     * @return array<array<string, mixed>>
     */
    public function delivery(): array
    {
        $response = $this->client->get('/enterprise/analytics/delivery');
        $items = $response['delivery'] ?? $response['data'] ?? $response;

        if (!is_array($items)) {
            return [];
        }

        return $items;
    }

    /**
     * @param array{period?: string} $options
     * @return array<string, mixed>
     */
    public function credits(array $options = []): array
    {
        $params = array_filter([
            'period' => $options['period'] ?? null,
        ], fn($v) => $v !== null);

        return $this->client->get('/enterprise/analytics/credits', $params);
    }
}

class EnterpriseSettings
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAutoTopUp(): array
    {
        return $this->client->get('/enterprise/settings/auto-top-up');
    }

    /**
     * @param array{enabled?: bool, threshold?: int, amount?: int, sourceWorkspaceId?: string} $options
     * @return array<string, mixed>
     */
    public function updateAutoTopUp(array $options): array
    {
        $payload = [];
        if (isset($options['enabled'])) {
            $payload['enabled'] = $options['enabled'];
        }
        if (isset($options['threshold'])) {
            $payload['threshold'] = $options['threshold'];
        }
        if (isset($options['amount'])) {
            $payload['amount'] = $options['amount'];
        }
        if (isset($options['sourceWorkspaceId'])) {
            $payload['sourceWorkspaceId'] = $options['sourceWorkspaceId'];
        }

        return $this->client->put('/enterprise/settings/auto-top-up', $payload);
    }
}

class EnterpriseBilling
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * @param array{period?: string, page?: int, limit?: int} $options
     * @return array<string, mixed>
     */
    public function getBreakdown(array $options = []): array
    {
        $params = array_filter([
            'period' => $options['period'] ?? null,
            'page' => isset($options['page']) ? (string) $options['page'] : null,
            'limit' => isset($options['limit']) ? (string) $options['limit'] : null,
        ], fn($v) => $v !== null);

        return $this->client->get('/enterprise/billing/workspace-breakdown', $params);
    }
}

class EnterpriseCredits
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return $this->client->get('/enterprise/credits');
    }

    /**
     * @param int $amount
     * @param string|null $description
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function deposit(int $amount, ?string $description = null): array
    {
        if ($amount <= 0) {
            throw new ValidationException('Amount must be a positive number');
        }

        $payload = ['amount' => $amount];
        if ($description !== null) {
            $payload['description'] = $description;
        }

        return $this->client->post('/enterprise/credits/deposit', $payload);
    }
}

/**
 * Adds agents in one request. Preview: the account needs the feature turned
 * on, or the API answers 403 feature_disabled.
 */
class EnterpriseAgents
{
    private Sendly $client;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
    }

    /**
     * Add an agent: their workspace, a hosted opt-in page, a toll-free number
     * (bought, which costs money, unless tollFreeNumber names the one already
     * on the workspace's verification), the toll-free verification, and
     * optionally an invitation and an API key. Runs in the background; read
     * progress with get(). The same externalId always returns the same
     * onboarding, and restarts it from the failed step when it failed.
     *
     * @param array{externalId: string, name: string, business: array<string, mixed>, tollFreeNumber?: string, invite?: array{email: string, role?: string, sendEmail?: bool}, apiKey?: array{name?: string, type?: string}} $options
     * @param string|null $idempotencyKey Sent as the Idempotency-Key header
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function onboard(array $options, ?string $idempotencyKey = null): array
    {
        if (!isset($options['externalId']) || trim((string) $options['externalId']) === '') {
            throw new ValidationException('externalId is required');
        }
        if (!isset($options['name']) || trim((string) $options['name']) === '') {
            throw new ValidationException('name is required');
        }

        return $this->client->post('/enterprise/agents', $options, $idempotencyKey);
    }

    /**
     * Read an onboarding: each step's status and, for a failed step, the
     * exact error. The first read after the api_key step completes carries
     * the key's secret in apiKey.key.
     *
     * @param string $onboardingId
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function get(string $onboardingId): array
    {
        if ($onboardingId === '') {
            throw new ValidationException('Onboarding ID is required');
        }

        return $this->client->get('/enterprise/agents/' . rawurlencode($onboardingId));
    }
}

class Enterprise
{
    private Sendly $client;
    public EnterpriseWorkspaces $workspaces;
    public EnterpriseWebhooks $webhooks;
    public EnterpriseAnalytics $analytics;
    public EnterpriseSettings $settings;
    public EnterpriseBilling $billing;
    public EnterpriseCredits $credits;
    public EnterpriseAgents $agents;

    public function __construct(Sendly $client)
    {
        $this->client = $client;
        $this->workspaces = new EnterpriseWorkspaces($client);
        $this->webhooks = new EnterpriseWebhooks($client);
        $this->analytics = new EnterpriseAnalytics($client);
        $this->settings = new EnterpriseSettings($client);
        $this->billing = new EnterpriseBilling($client);
        $this->credits = new EnterpriseCredits($client);
        $this->agents = new EnterpriseAgents($client);
    }

    /**
     * @return array<string, mixed>
     */
    public function getAccount(): array
    {
        return $this->client->get('/enterprise/account');
    }

    /**
     * @param array{name: string, sourceWorkspaceId?: string, inheritWithNewNumber?: bool, verification?: array, creditAmount?: int, creditSourceWorkspaceId?: string, keyName?: string, keyType?: string, webhookUrl?: string, generateOptInPage?: bool} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function provision(array $options): array
    {
        if (empty($options['name'])) {
            throw new ValidationException('Workspace name is required');
        }

        $payload = ['name' => $options['name']];

        if (isset($options['sourceWorkspaceId'])) {
            $payload['sourceWorkspaceId'] = $options['sourceWorkspaceId'];
        }
        if (!empty($options['inheritWithNewNumber'])) {
            $payload['inheritWithNewNumber'] = true;
        }
        if (isset($options['verification'])) {
            $payload['verification'] = $options['verification'];
        }
        if (isset($options['creditAmount'])) {
            $payload['creditAmount'] = $options['creditAmount'];
        }
        if (isset($options['creditSourceWorkspaceId'])) {
            $payload['creditSourceWorkspaceId'] = $options['creditSourceWorkspaceId'];
        }
        if (isset($options['keyName'])) {
            $payload['keyName'] = $options['keyName'];
        }
        if (isset($options['keyType'])) {
            $payload['keyType'] = $options['keyType'];
        }
        if (isset($options['webhookUrl'])) {
            $payload['webhookUrl'] = $options['webhookUrl'];
        }
        if (isset($options['generateOptInPage'])) {
            $payload['generateOptInPage'] = $options['generateOptInPage'];
        }

        return $this->client->post('/enterprise/workspaces/provision', $payload);
    }

    /**
     * @param array{businessName: string, useCase?: string, useCaseSummary?: string, contactEmail?: string, contactPhone?: string, businessAddress?: string, socialUrl?: string} $options
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function generateBusinessPage(array $options): array
    {
        if (empty($options['businessName'])) {
            throw new ValidationException('Business name is required');
        }

        $payload = ['businessName' => $options['businessName']];
        if (isset($options['useCase'])) {
            $payload['useCase'] = $options['useCase'];
        }
        if (isset($options['useCaseSummary'])) {
            $payload['useCaseSummary'] = $options['useCaseSummary'];
        }
        if (isset($options['contactEmail'])) {
            $payload['contactEmail'] = $options['contactEmail'];
        }
        if (isset($options['contactPhone'])) {
            $payload['contactPhone'] = $options['contactPhone'];
        }
        if (isset($options['businessAddress'])) {
            $payload['businessAddress'] = $options['businessAddress'];
        }
        if (isset($options['socialUrl'])) {
            $payload['socialUrl'] = $options['socialUrl'];
        }

        return $this->client->post('/enterprise/business-page/generate', $payload);
    }

    /**
     * Upload a business registration document for a toll-free verification.
     *
     * The API takes a PNG, JPEG, GIF or WEBP image, or a PDF, up to 10 MB,
     * and reads the file part's content type: any other type is refused.
     * The type is guessed from the file name's extension; pass
     * `contentType` when the name has no extension or a different one.
     *
     * @param string $filePath
     * @param array{workspaceId?: string, verificationId?: string, contentType?: string} $options
     *   `contentType` is the file part's MIME type: `image/png`, `image/jpeg`,
     *   `image/gif`, `image/webp` or `application/pdf`.
     * @return array{url: string, id: string}
     * @throws ValidationException
     */
    public function uploadVerificationDocument(string $filePath, array $options = []): array
    {
        if (empty($filePath)) {
            throw new ValidationException('File path is required');
        }

        if (!file_exists($filePath)) {
            throw new ValidationException('File not found: ' . $filePath);
        }

        $multipart = [
            [
                'name' => 'file',
                'contents' => fopen($filePath, 'r'),
                'filename' => basename($filePath),
            ],
        ];

        if (isset($options['contentType'])) {
            $multipart[0]['headers'] = ['Content-Type' => $options['contentType']];
        }

        if (isset($options['workspaceId'])) {
            $multipart[] = [
                'name' => 'workspaceId',
                'contents' => $options['workspaceId'],
            ];
        }

        if (isset($options['verificationId'])) {
            $multipart[] = [
                'name' => 'verificationId',
                'contents' => $options['verificationId'],
            ];
        }

        return $this->client->postMultipart('/enterprise/verification-document/upload', $multipart);
    }
}
