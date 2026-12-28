<?= "<?php\n" ?>
/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace <?= $namespace ?>;

use <?= $llm_client_full_name ?>;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class <?= $class_name ?> extends TestCase
{
    private function createConfigService(array $values): ConfigServiceInterface
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap(
            array_map(fn (string $key, mixed $value) => [$key, $value], array_keys($values), array_values($values))
        );

        return $configService;
    }

    public function testIsEnabledRequiresAnApiKey(): void
    {
        $client = new <?= $llm_client_short_name ?>(
            new MockHttpClient(),
            $this->createConfigService(['donovan-qa-llm-api-key' => null]),
            $this->createStub(LoggerInterface::class),
        );

        $this->assertFalse($client->isEnabled());
    }

    public function testIsEnabledRequiresExplicitEnabled(): void
    {
        $client = new <?= $llm_client_short_name ?>(
            new MockHttpClient(),
            $this->createConfigService([
                'donovan-qa-llm-enabled' => false,
                'donovan-qa-llm-provider' => 'anthropic',
                'donovan-qa-llm-api-key' => 'anthropic-key',
                'donovan-qa-llm-model' => 'claude-haiku-4-5',
                'donovan-qa-llm-base-uri' => 'https://api.anthropic.com/v1',
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $this->assertFalse($client->isEnabled());
    }

    public function testIsEnabledRequiresAModelAndBaseUriForEuria(): void
    {
        $client = new <?= $llm_client_short_name ?>(
            new MockHttpClient(),
            $this->createConfigService([
                'donovan-qa-llm-enabled' => true,
                'donovan-qa-llm-provider' => 'euria',
                'donovan-qa-llm-api-key' => 'euria-key',
                'donovan-qa-llm-model' => null,
                'donovan-qa-llm-base-uri' => null,
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $this->assertFalse($client->isEnabled());
    }

    public function testAskReturnsNullWhenDisabled(): void
    {
        $client = new <?= $llm_client_short_name ?>(
            new MockHttpClient(),
            $this->createConfigService(['donovan-qa-llm-api-key' => null]),
            $this->createStub(LoggerInterface::class),
        );

        $this->assertNull($client->ask('Which block for a gallery?', 'context'));
    }

    public function testAskParsesTheTrailingSourcesLineFromAnthropic(): void
    {
        $httpClient = new MockHttpClient(
            fn (string $method, string $url, array $options) => new MockResponse(
                json_encode([
                    'content' => [['text' => "Use the collection block.\nSOURCES: collection"]],
                ]),
                ['http_code' => 200]
            )
        );

        $client = new <?= $llm_client_short_name ?>(
            $httpClient,
            $this->createConfigService([
                'donovan-qa-llm-enabled' => true,
                'donovan-qa-llm-provider' => 'anthropic',
                'donovan-qa-llm-api-key' => 'anthropic-key',
                'donovan-qa-llm-model' => 'claude-haiku-4-5',
                'donovan-qa-llm-base-uri' => 'https://api.anthropic.com/v1',
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $result = $client->ask('Which block for a gallery?', 'context');

        $this->assertSame('Use the collection block.', $result['answer']);
        $this->assertSame(['collection'], $result['sourceKinds']);
    }

    // A model that thinks answers its thinking first: the answer is read in the text blocks, wherever they stand
    public function testAskReadsTheAnswerBehindTheThinkingOfTheModel(): void
    {
        $client = new <?= $llm_client_short_name ?>(
            new MockHttpClient(new MockResponse((string) json_encode([
                'content' => [
                    ['type' => 'thinking', 'thinking' => '', 'signature' => 'abc'],
                    ['type' => 'text', 'text' => "Use the collection block.\nSOURCES: collection"],
                ],
            ]))),
            $this->createConfigService([
                'donovan-qa-llm-enabled' => true,
                'donovan-qa-llm-provider' => 'anthropic',
                'donovan-qa-llm-api-key' => 'anthropic-key',
                'donovan-qa-llm-model' => 'claude-haiku-4-5',
                'donovan-qa-llm-base-uri' => 'https://api.anthropic.com/v1',
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $result = $client->ask('Which block for a gallery?', 'context');

        $this->assertSame('Use the collection block.', $result['answer']);
        $this->assertSame(['collection'], $result['sourceKinds']);
    }

    // The context is in French: the reader's locale is what makes an English page get an English answer
    public function testAskTellsTheModelTheReadersLocale(): void
    {
        $sent = null;
        $httpClient = new MockHttpClient(function (string $method, string $url, array $options) use (&$sent): MockResponse {
            $sent = json_decode($options['body'], true);

            return new MockResponse(json_encode(['content' => [['text' => "Use the collection block.\nSOURCES: none"]]]), ['http_code' => 200]);
        });

        $client = new <?= $llm_client_short_name ?>(
            $httpClient,
            $this->createConfigService([
                'donovan-qa-llm-enabled' => true,
                'donovan-qa-llm-provider' => 'anthropic',
                'donovan-qa-llm-api-key' => 'anthropic-key',
                'donovan-qa-llm-model' => 'claude-haiku-4-5',
                'donovan-qa-llm-base-uri' => 'https://api.anthropic.com/v1',
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $client->ask('Which block for a gallery?', 'context', 'en');

        $this->assertStringContainsString('locale "en"', $sent['system']);
    }

    // The split takes the last "SOURCES:" of the text, not the first: an answer naming the word on its way used to be cut short there
    public function testAskKeepsAnAnswerThatNamesSourcesBeforeItsOwnLine(): void
    {
        $httpClient = new MockHttpClient(
            fn (string $method, string $url, array $options) => new MockResponse(
                json_encode([
                    'content' => [['text' => "The SOURCES: line comes last.\nSOURCES: collection"]],
                ]),
                ['http_code' => 200]
            )
        );

        $client = new <?= $llm_client_short_name ?>(
            $httpClient,
            $this->createConfigService([
                'donovan-qa-llm-enabled' => true,
                'donovan-qa-llm-provider' => 'anthropic',
                'donovan-qa-llm-api-key' => 'anthropic-key',
                'donovan-qa-llm-model' => 'claude-haiku-4-5',
                'donovan-qa-llm-base-uri' => 'https://api.anthropic.com/v1',
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $result = $client->ask('Which block for a gallery?', 'context');

        $this->assertSame('The SOURCES: line comes last.', $result['answer']);
        $this->assertSame(['collection'], $result['sourceKinds']);
    }

    public function testAskKeepsGuidedTourIdentifiersAlongsideBlockKinds(): void
    {
        $httpClient = new MockHttpClient(
            fn (string $method, string $url, array $options) => new MockResponse(
                json_encode([
                    'content' => [['text' => "Follow the media library tour.\nSOURCES: collection, tour:media-library"]],
                ]),
                ['http_code' => 200]
            )
        );

        $client = new <?= $llm_client_short_name ?>(
            $httpClient,
            $this->createConfigService([
                'donovan-qa-llm-enabled' => true,
                'donovan-qa-llm-provider' => 'anthropic',
                'donovan-qa-llm-api-key' => 'anthropic-key',
                'donovan-qa-llm-model' => 'claude-haiku-4-5',
                'donovan-qa-llm-base-uri' => 'https://api.anthropic.com/v1',
            ]),
            $this->createStub(LoggerInterface::class),
        );

        $result = $client->ask('How do I add an image?', 'context');

        $this->assertSame(['collection', 'tour:media-library'], $result['sourceKinds']);
    }
}
