<?= "<?php\n" ?>
/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
namespace <?= $namespace ?>;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// Calls the LLM answering the Q&A questions: Anthropic's native API, or any OpenAI-compatible one
class <?= $class_name ?>
{
    private const MAX_TOKENS = 1024;

    // Config entries the call cannot be built without - see isEnabled()
    private const REQUIRED_SLUGS = [
        'donovan-qa-llm-api-key',
        'donovan-qa-llm-provider',
        'donovan-qa-llm-model',
        'donovan-qa-llm-base-uri',
    ];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ConfigServiceInterface $configService,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function isEnabled(): bool
    {
        // Explicit master switch, so the feature toggles off without clearing credentials
        if (true !== $this->configService->get('donovan-qa-llm-enabled')) {
            return false;
        }

        // Every setting comes from its own entry, none defaulted in code: an empty one keeps the feature off rather than running on a model the administrator cannot read
        foreach (self::REQUIRED_SLUGS as $slug) {
            if (!$this->configService->get($slug)) {
                return false;
            }
        }

        return true;
    }

    // "sourceKinds" holds what the model cited: a block kind, or a guided project prefixed "tour:" - the context builder tells them apart
    // @return array{answer: string, sourceKinds: string[], inputTokens: int, outputTokens: int}|null
    public function ask(string $question, string $context, string $locale = ''): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $provider = (string) $this->configService->get('donovan-qa-llm-provider');
        $apiKey = (string) $this->configService->get('donovan-qa-llm-api-key');

        try {
            return match ($provider) {
                'anthropic' => $this->callAnthropic($question, $this->systemPrompt($context, $locale), $apiKey),
                'euria' => $this->callEuria($question, $this->systemPrompt($context, $locale), $apiKey),
                default => null,
            };
        } catch (ExceptionInterface $e) {
            $this->logger->error('Donovan Q&A request failed: {message}', ['message' => $e->getMessage()]);

            return null;
        }
    }

    private function callAnthropic(string $question, string $systemPrompt, string $apiKey): array
    {
        $uri = (string) $this->configService->get('donovan-qa-llm-base-uri');
        $model = (string) $this->configService->get('donovan-qa-llm-model');

        $response = $this->httpClient->request('POST', $uri, [
            'headers' => [
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ],
            'json' => [
                'model' => $model,
                'max_tokens' => self::MAX_TOKENS,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $question],
                ],
            ],
            'timeout' => 20,
        ]);

        $data = $response->toArray();
        // Only the text blocks carry a "text", a model that thinks putting its thinking blocks ahead of them
        $parsed = $this->parseSourcedAnswer(implode('', array_column($data['content'] ?? [], 'text')));

        return [
            'answer' => $parsed['answer'],
            'sourceKinds' => $parsed['sourceKinds'],
            'inputTokens' => (int) ($data['usage']['input_tokens'] ?? 0),
            'outputTokens' => (int) ($data['usage']['output_tokens'] ?? 0),
        ];
    }

    // Euria (Infomaniak AI Tools) exposes an OpenAI-compatible chat completions API
    private function callEuria(string $question, string $systemPrompt, string $apiKey): array
    {
        $uri = rtrim((string) $this->configService->get('donovan-qa-llm-base-uri'), '/') . '/chat/completions';
        $model = (string) $this->configService->get('donovan-qa-llm-model');

        $response = $this->httpClient->request('POST', $uri, [
            'auth_bearer' => $apiKey,
            'json' => [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $question],
                ],
            ],
            'timeout' => 20,
        ]);

        $data = $response->toArray();
        $parsed = $this->parseSourcedAnswer((string) ($data['choices'][0]['message']['content'] ?? ''));

        return [
            'answer' => $parsed['answer'],
            'sourceKinds' => $parsed['sourceKinds'],
            'inputTokens' => (int) ($data['usage']['prompt_tokens'] ?? 0),
            'outputTokens' => (int) ($data['usage']['completion_tokens'] ?? 0),
        ];
    }

    // The context is written in French: without a locale the model answers in it, with one in the reader's language
    private function systemPrompt(string $context, string $locale): string
    {
        return "You are the admin dashboard assistant. Answer only from the following context, which documents the available blocks and the guided tours walking through a task in the back office. If the question is unrelated, say so plainly rather than inventing anything outside this context.\n\n"
            . "When a guided tour covers the task the question describes, say so and cite it: the reader is offered to start it right where they are reading your answer.\n\n"
            . "Always end your answer with a line exactly formatted as \"SOURCES: id1, id2\" listing the identifiers (the word after \"###\" in the context, a bare one for a block, a \"tour:\" one for a guided tour) you relied on, or \"SOURCES: none\" if none applies.\n\n"
            // Sent on its own, six tokens and nothing else, on a question the context did not cover: it is a footer under an answer, never the answer
            . "That line always comes under a written answer: answer in at least one sentence first, even to say the context does not cover the question, and never send that line on its own.\n\n"
            . ('' !== $locale ? "Answer in the language of the locale \"{$locale}\", whatever the language of the context.\n\n" : '')
            . $context;
    }

    // Splits the trailing "SOURCES:" line off; a malformed one degrades to zero sources, never a failure
    private function parseSourcedAnswer(string $rawAnswer): array
    {
        // Greedy, so the split happens on the last "SOURCES:" of the text rather than the first: the line is asked for at the end, and an answer naming the word earlier would otherwise be cut short there
        if (!preg_match('/^(.*)\n*SOURCES:\s*(.*)$/is', trim($rawAnswer), $matches)) {
            return ['answer' => trim($rawAnswer), 'sourceKinds' => []];
        }

        $kinds = array_filter(
            array_map('trim', explode(',', $matches[2])),
            static fn (string $kind): bool => '' !== $kind && 'none' !== strtolower($kind),
        );

        return ['answer' => trim($matches[1]), 'sourceKinds' => array_values($kinds)];
    }
}
