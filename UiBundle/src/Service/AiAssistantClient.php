<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Management\GuidedProjectBuilder;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Contract\AiAssistantClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// Default client posting to "ui-ai-assistant-dashboard-endpoint" with a Bearer token; empty by default
class AiAssistantClient implements AiAssistantClientInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ConfigServiceInterface $configService,
        private readonly GuidedProjectBuilder $guidedProjectBuilder,
        private readonly LoggerInterface $logger,
    ) {
    }

    // Both credentials filled is the switch, like the rephrasing and the site search: an endpoint without its token answers nothing anyway
    public function isEnabled(): bool
    {
        return (bool) $this->configService->get('ui-ai-assistant-dashboard-endpoint')
            && (bool) $this->configService->get('ui-ai-assistant-dashboard-token');
    }

    public function ask(string $question, ?string $locale = null): ?array
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $endpoint = $this->configService->get('ui-ai-assistant-dashboard-endpoint');
        $token = $this->configService->get('ui-ai-assistant-dashboard-token');

        try {
            $response = $this->httpClient->request('POST', $endpoint, [
                'auth_bearer' => $token,
                // The language the reader reads in, the backend's own documentation being written in French
                'json' => ['question' => $question] + (null !== $locale && '' !== $locale ? ['locale' => $locale] : []),
                // Idle timeout covering the whole backend budget, above its cache-miss work, since nothing comes back early
                'timeout' => 45,
            ]);

            $data = $response->toArray();
            $answer = (string) ($data['answer'] ?? '');

            // No text is no answer, whatever status code carried it: null is what the controller turns into the "unavailable" the widget shows, rather than an empty line the reader reads as nothing having happened
            if ('' === trim($answer)) {
                $this->logger->error('AI assistant answered with no text.');

                return null;
            }

            return [
                'answer' => $answer,
                'sources' => $this->resolveSources(is_array($data['sources'] ?? null) ? $data['sources'] : []),
            ];
        } catch (ExceptionInterface $e) {
            $this->logger->error('AI assistant request failed: {message}', ['message' => $e->getMessage()]);

            return null;
        }
    }

    // Guided project sources are resolved on this site, as the shared backend may name absent or forbidden ones
    private function resolveSources(array $sources): array
    {
        $resolved = [];
        foreach ($sources as $source) {
            if (!is_array($source)) {
                continue;
            }

            $slug = (string) ($source['project'] ?? '');
            if ('' === $slug) {
                $resolved[] = ['label' => (string) ($source['label'] ?? ''), 'url' => (string) ($source['url'] ?? '')];

                continue;
            }

            $project = $this->guidedProjectBuilder->getProject($slug);
            if (null !== $project) {
                // The film beside the button (see GuidedProjectBuilder::filmUrl())
                $resolved[] = ['label' => $project['label'], 'url' => '', 'project' => $slug, 'film' => $project['film'] ?? null];

                continue;
            }

            $film = $this->filmSource($slug);
            if (null !== $film) {
                $resolved[] = $film;
            }
        }

        return $resolved;
    }

    // A parcours the reader can't start is shown as a film link if available, else dropped
    private function filmSource(string $slug): ?array
    {
        foreach ($this->guidedProjectBuilder->getAllProjects() as $project) {
            if ($slug === $project['slug'] && null !== ($project['film'] ?? null)) {
                return ['label' => $project['label'], 'url' => $project['film']];
            }
        }

        return null;
    }
}
