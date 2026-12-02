<?php

declare(strict_types=1);

namespace Sendly\Tests;

use PHPUnit\Framework\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use Sendly\Sendly;
use Sendly\Resources\Embed;
use Sendly\Exceptions\ValidationException;
use Sendly\Exceptions\NotFoundException;
use ReflectionClass;

class EmbedTest extends TestCase
{
    private array $history = [];

    private function createMockClient(array $responses): Sendly
    {
        $this->history = [];
        $handlerStack = HandlerStack::create(new MockHandler($responses));
        $handlerStack->push(Middleware::history($this->history));

        $client = new Sendly('test_api_key', ['maxRetries' => 0]);
        $property = (new ReflectionClass($client))->getProperty('httpClient');
        $property->setValue($client, new Client(['handler' => $handlerStack]));

        return $client;
    }

    private function session(): array
    {
        return [
            'object' => 'embed_session',
            'id' => 'embs_0123456789abcdef0123456789abcdef',
            'token' => 'emb_payload.signature',
            'workspaceId' => 'ws_1',
            'components' => ['conversation'],
            'allowedOrigins' => ['https://crm.example.com'],
            'contactPhone' => '+15555550123',
            'readOnly' => false,
            'theme' => ['accentColor' => '#2563eb', 'appearance' => 'system', 'radius' => 'md'],
            'urls' => ['conversation' => 'https://sendly.live/embed/conversation?token=emb_payload.signature'],
            'testMode' => false,
            'expiresAt' => '2026-12-01T18:15:00.000Z',
            'createdAt' => '2026-12-01T18:00:00.000Z',
        ];
    }

    public function testCreateSessionPostsTheBodyAndReturnsTheSession(): void
    {
        $client = $this->createMockClient([new Response(201, [], json_encode($this->session()))]);

        $session = $client->embed()->createSession([
            'components' => [Embed::CONVERSATION],
            'allowedOrigins' => ['https://crm.example.com'],
            'contactPhone' => '+15555550123',
            'expiresInMinutes' => 30,
            'theme' => ['accentColor' => '#2563eb'],
        ]);

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertStringEndsWith('/embed/sessions', $request->getUri()->getPath());
        $this->assertSame([
            'components' => ['conversation'],
            'allowedOrigins' => ['https://crm.example.com'],
            'contactPhone' => '+15555550123',
            'expiresInMinutes' => 30,
            'theme' => ['accentColor' => '#2563eb'],
        ], json_decode((string) $request->getBody(), true));

        $this->assertSame('emb_payload.signature', $session['token']);
        $this->assertSame('ws_1', $session['workspaceId']);
        $this->assertStringEndsWith('token=emb_payload.signature', $session['urls']['conversation']);
    }

    public function testCreateSessionValidatesBeforeCallingTheApi(): void
    {
        $client = $this->createMockClient([]);
        $cases = [
            ['allowedOrigins' => ['https://crm.example.com']],
            ['components' => [Embed::INBOX]],
            ['components' => [Embed::CONVERSATION], 'allowedOrigins' => ['https://crm.example.com']],
        ];

        foreach ($cases as $params) {
            try {
                $client->embed()->createSession($params);
                $this->fail('Expected ValidationException');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->assertCount(0, $this->history);
    }

    public function testCreateSessionWhileEmbedIsOffThrowsNotFound(): void
    {
        $client = $this->createMockClient([
            new RequestException(
                'HTTP 404',
                new Request('POST', '/embed/sessions'),
                new Response(404, [], json_encode([
                    'error' => 'embed_not_enabled',
                    'message' => 'Embedded components are not enabled for your account.',
                ]))
            ),
        ]);

        try {
            $client->embed()->createSession([
                'components' => [Embed::INBOX],
                'allowedOrigins' => ['https://crm.example.com'],
                'readOnly' => true,
            ]);
            $this->fail('Expected NotFoundException');
        } catch (NotFoundException $e) {
            $this->assertSame(Embed::EMBED_NOT_ENABLED, $e->getApiErrorCode());
        }
    }
}
