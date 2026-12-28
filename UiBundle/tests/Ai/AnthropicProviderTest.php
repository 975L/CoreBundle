<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Ai;

use c975L\UiBundle\Ai\AnthropicProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

// A model that thinks answers its thinking first: the answer is what its text blocks hold, wherever they stand
class AnthropicProviderTest extends TestCase
{
    /** @return iterable<string, array{list<array<string, string>>, string}> */
    public static function contents(): iterable
    {
        yield 'text alone' => [[['type' => 'text', 'text' => 'answer']], 'answer'];
        yield 'thinking first' => [[['type' => 'thinking', 'thinking' => '', 'signature' => 'abc'], ['type' => 'text', 'text' => 'answer']], 'answer'];
        yield 'text in two blocks' => [[['type' => 'text', 'text' => 'ans'], ['type' => 'text', 'text' => 'wer']], 'answer'];
        yield 'no text' => [[['type' => 'thinking', 'thinking' => '', 'signature' => 'abc']], ''];
        yield 'nothing' => [[], ''];
    }

    /** @param list<array<string, string>> $content */
    #[DataProvider('contents')]
    public function testTheAnswerIsReadInTheTextBlocks(array $content, string $expected): void
    {
        $client = new MockHttpClient(new MockResponse((string) json_encode([
            'content' => $content,
            'usage' => ['input_tokens' => 12, 'output_tokens' => 34],
            'stop_reason' => 'end_turn',
        ])));

        $answer = new AnthropicProvider($client)->complete('question', null, 400, [], ['base-uri' => 'https://api.example/v1/messages', 'api-key' => 'key', 'model' => 'model']);

        $this->assertSame(['text' => $expected, 'inputTokens' => 12, 'outputTokens' => 34, 'truncated' => false], $answer);
    }

    /** @return iterable<string, array{string, ?array<string, string>}> */
    public static function models(): iterable
    {
        yield 'opus 5' => ['claude-opus-5', ['effort' => 'low']];
        yield 'opus 5.6' => ['claude-opus-5-6', ['effort' => 'low']];
        yield 'sonnet 5.6' => ['claude-sonnet-5-6', ['effort' => 'low']];
        yield 'haiku 5.5' => ['claude-haiku-5-5', ['effort' => 'low']];
        yield 'fable 5.2' => ['claude-fable-5-2', ['effort' => 'low']];
        yield 'haiku 4.5, refusing it' => ['claude-haiku-4-5', null];
        yield 'dated sonnet 4.5, refusing it' => ['claude-sonnet-4-5-20250929', null];
        yield 'opus 4.8, not thinking unless asked' => ['claude-opus-4-8', null];
    }

    // Thinking counts against the ceiling: a model that thinks by default is asked to do it as little as it can
    /** @param ?array<string, string> $expected */
    #[DataProvider('models')]
    public function testOnlyAModelThatThinksIsAskedForTheLowEffort(string $model, ?array $expected): void
    {
        $body = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$body): MockResponse {
            $body = json_decode($options['body'], true);

            return new MockResponse((string) json_encode(['content' => [['type' => 'text', 'text' => 'answer']]]));
        });

        new AnthropicProvider($client)->complete('question', null, 400, [], ['base-uri' => 'https://api.example/v1/messages', 'api-key' => 'key', 'model' => $model]);

        $this->assertSame($expected, $body['output_config'] ?? null);
    }
}
