<?php

declare(strict_types=1);

namespace Sendly\Tests;

use PHPUnit\Framework\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Sendly\Sendly;
use Sendly\Exceptions\NotFoundException;
use Sendly\Exceptions\ValidationException;
use ReflectionClass;

/**
 * Tests for call notes and the agent handover to a person (preview)
 */
class CallNotesTest extends TestCase
{
    private const CALL_ID = '6f1c2d3e-4a5b-4c6d-8e9f-0a1b2c3d4e5f';

    /** @var array<int, array{request: RequestInterface, response: ?Response}> */
    private array $history = [];

    private function createMockClient(array $responses): Sendly
    {
        $this->history = [];
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);
        $handlerStack->push(Middleware::history($this->history));
        $httpClient = new Client(['handler' => $handlerStack]);

        $client = new Sendly('test_api_key', ['maxRetries' => 0]);
        $reflection = new ReflectionClass($client);
        $property = $reflection->getProperty('httpClient');
        $property->setValue($client, $httpClient);

        return $client;
    }

    private function notes(): array
    {
        return [
            'object' => 'call_summary',
            'callId' => self::CALL_ID,
            'status' => 'ready',
            'summary' => 'The caller asked to move their cleaning to Friday.',
            'callerIntent' => 'Reschedule a cleaning.',
            'outcome' => 'Request taken.',
            'nextSteps' => ['Move the booking', 'Text the caller'],
            'sentiment' => 'positive',
            'followUpAt' => null,
            'failureReason' => null,
            'completedAt' => '2026-12-01T15:04:05.000Z',
        ];
    }

    private function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    public function testSummaryReadsTheNotes(): void
    {
        $client = $this->createMockClient([$this->json($this->notes())]);

        $notes = $client->calls->summary(self::CALL_ID);

        $this->assertSame('ready', $notes['status']);
        $this->assertSame('Reschedule a cleaning.', $notes['callerIntent']);
        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertStringEndsWith('/calls/' . self::CALL_ID . '/summary', $request->getUri()->getPath());
    }

    public function testSummaryRequiresAnId(): void
    {
        $client = $this->createMockClient([]);
        $this->expectException(ValidationException::class);
        $client->calls->summary('');
    }

    public function testSummaryNotEnabled(): void
    {
        $client = $this->createMockClient([
            $this->json(['error' => 'call_summaries_not_enabled', 'message' => "Call summaries aren't switched on for this workspace yet."], 404),
        ]);

        $this->expectException(NotFoundException::class);
        $client->calls->summary(self::CALL_ID);
    }

    public function testCallSummariesGetAndUpdate(): void
    {
        $client = $this->createMockClient([
            $this->json(['object' => 'voice_call_summary_settings', 'enabled' => false]),
            $this->json(['object' => 'voice_call_summary_settings', 'enabled' => true]),
        ]);

        $this->assertFalse($client->voice->callSummaries()->get()['enabled']);
        $this->assertTrue($client->voice->callSummaries->update(true)['enabled']);

        $patch = $this->history[1]['request'];
        $this->assertSame('PATCH', $patch->getMethod());
        $this->assertSame(['enabled' => true], json_decode((string) $patch->getBody(), true));
    }

    public function testAgentUpdateSendsHandover(): void
    {
        $client = $this->createMockClient([
            $this->json(['id' => 'agent_1', 'object' => 'voice_agent', 'handover' => ['enabled' => true, 'number' => '+15555550142', 'whenToHandOver' => 'billing']]),
            $this->json(['id' => 'agent_1', 'object' => 'voice_agent']),
        ]);

        $agent = $client->voice->agents->update('agent_1', [
            'handover' => ['enabled' => true, 'number' => '+15555550142', 'whenToHandOver' => 'billing', 'other' => 'dropped'],
        ]);
        $client->voice->agents->update('agent_1', ['handover' => null]);

        $this->assertSame(
            ['handover' => ['enabled' => true, 'number' => '+15555550142', 'whenToHandOver' => 'billing']],
            json_decode((string) $this->history[0]['request']->getBody(), true)
        );
        $this->assertSame(['handover' => null], json_decode((string) $this->history[1]['request']->getBody(), true));
        $this->assertSame('billing', $agent['handover']['whenToHandOver']);
    }
}
