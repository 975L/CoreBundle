<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

// An LLM API for the AI features, auto-tagged and listed in "<prefix>-provider", receiving each feature's key, base URI and model
#[AutoconfigureTag('c975l.ai_provider')]
interface AiProviderInterface
{
    // Idle timeout: a model reading a photo takes longer before its first byte than one reading a sentence
    public const int TIMEOUT = 20;

    public const int TIMEOUT_WITH_IMAGES = 60;

    // What a feature's "<prefix>-provider" names it by ("anthropic")
    public function getSlug(): string;

    // Returns the answer and billed tokens, $images being data URIs; "truncated" when cut off; throws on transport or HTTP failure
    /**
     * @param list<string>                                            $images
     * @param array{api-key: string, base-uri: string, model: string} $settings
     *
     * @return array{text: string, inputTokens: int, outputTokens: int, truncated?: bool}
     *
     * @throws ExceptionInterface
     */
    public function complete(string $prompt, ?string $system, int $maxTokens, array $images, array $settings): array;
}
