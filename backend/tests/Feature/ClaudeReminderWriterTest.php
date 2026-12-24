<?php

namespace Tests\Feature;

use Anthropic\Client;
use App\Enums\ReminderLanguage;
use App\Exceptions\ReminderFailed;
use App\Services\Reminders\ClaudeReminderWriter;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Tests\TestCase;

/**
 * The real SDK with a fake network: these tests check the request and the handling of each answer without any API call.
 */
class ClaudeReminderWriterTest extends TestCase
{
    /** @var list<RequestInterface> */
    private array $sent = [];

    public function test_it_sends_only_the_first_name_and_language_and_reads_the_json_answer(): void
    {
        $reply = $this->writer($this->answer('{"message":"Dear Ravi, {amount} is pending."}'))
            ->write('Ravi', ReminderLanguage::Hindi);

        $this->assertSame('Dear Ravi, {amount} is pending.', $reply->template);
        $this->assertSame(['claude-opus-5-6', 400, 150], [$reply->model, $reply->inputTokens, $reply->outputTokens]);
        $this->assertFalse($reply->isSample);

        $this->assertCount(1, $this->sent);
        $body = json_decode((string) $this->sent[0]->getBody(), true);
        $this->assertSame('claude-opus-5-6', $body['model']);
        $this->assertSame([['role' => 'user', 'content' => '{"first_name":"Ravi","language":"Hindi"}']], $body['messages']);
        $this->assertSame('low', $body['output_config']['effort']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame(['message'], $body['output_config']['format']['schema']['required']);
    }

    public function test_a_refused_cut_short_or_broken_answer_has_no_text_but_keeps_its_tokens(): void
    {
        $answers = [
            $this->answer('{"message":"Dear Ravi"}', 'max_tokens'),
            $this->answer('', 'refusal'),
            $this->answer('{"message":', 'schema_enforcement_failed'),
            $this->answer('{"text":"wrong key"}'),
        ];

        $writer = $this->writer(...$answers);

        foreach ($answers as $ignored) {
            $reply = $writer->write('Ravi', ReminderLanguage::English);
            $this->assertNull($reply->template);
            $this->assertSame(400, $reply->inputTokens);
        }
    }

    #[DataProvider('errors')]
    public function test_errors_are_explained_and_only_temporary_ones_are_tried_again(Response|ConnectException $error, bool $canRetry, string $text): void
    {
        try {
            $this->writer($error)->write('Ravi', ReminderLanguage::English);
            $this->fail('No error was reported.');
        } catch (ReminderFailed $exception) {
            $this->assertSame($canRetry, $exception->canRetry);
            $this->assertStringContainsString($text, $exception->getMessage());
            $this->assertStringNotContainsString('secret detail', $exception->getMessage());
        }

        // The SDK does not retry by itself, because the queue does.
        $this->assertCount(1, $this->sent);
    }

    /**
     * @return array<string, array{Response|ConnectException, bool, string}>
     */
    public static function errors(): array
    {
        $error = fn (int $status, string $type) => new Response($status, ['Content-Type' => 'application/json'], (string) json_encode([
            'type' => 'error', 'error' => ['type' => $type, 'message' => 'secret detail'],
        ]));

        return [
            'wrong key' => [$error(401, 'authentication_error'), false, 'API key'],
            'bad request' => [$error(400, 'invalid_request_error'), false, 'model name'],
            'too many requests' => [$error(429, 'rate_limit_error'), true, 'too many requests'],
            'server error' => [$error(500, 'api_error'), true, 'did not answer'],
            'overloaded' => [$error(529, 'overloaded_error'), true, 'did not answer'],
            'timeout' => [new ConnectException('secret detail', new Request('POST', '/v1/messages')), true, 'did not answer'],
        ];
    }

    private function writer(Response|ConnectException ...$answers): ClaudeReminderWriter
    {
        $handler = HandlerStack::create(new MockHandler(array_values($answers)));
        $handler->push(Middleware::tap(function (RequestInterface $request) {
            $this->sent[] = $request;
        }));

        $client = new Client(apiKey: 'fake-key-for-tests', requestOptions: [
            'transporter' => new HttpClient(['handler' => $handler, 'http_errors' => false]),
            'maxRetries' => 0,
        ]);

        return new ClaudeReminderWriter($client, 'claude-opus-5-6');
    }

    private function answer(string $text, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-opus-5-6',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'test'],
                ['type' => 'text', 'text' => $text, 'citations' => null],
            ],
            'stop_reason' => $stopReason,
            'stop_sequence' => null,
            'usage' => ['input_tokens' => 400, 'output_tokens' => 150],
        ]));
    }
}
