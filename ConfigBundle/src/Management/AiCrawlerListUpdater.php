<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Repository\ConfigRepository;
use c975L\ConfigBundle\Service\AiCrawlerListClient;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Doctrine\ORM\EntityManagerInterface;

// Nightly merge of the ai.robots.txt list into "seo-robots-ai-crawlers", answer engines excluded
class AiCrawlerListUpdater
{
    // What "seo-robots-ai-crawlers-source" holds to say this site reviews its list itself, see compare()
    public const NO_SOURCE = 'none';

    // Never merged, since answer engines cite pages and read llms.txt, reported as a site may add them
    public const ANSWER_ENGINES = [
        'Applebot',
        'Bingbot',
        'ChatGPT-User',
        'Claude-SearchBot',
        'Claude-User',
        'DuckAssistBot',
        'facebookexternalhit',
        'Googlebot',
        'meta-externalfetcher',
        'OAI-SearchBot',
        'Perplexity-User',
        'PerplexityBot',
        'YouBot',
    ];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly AiCrawlerListClient $aiCrawlerListClient,
        private readonly ConfigRepository $configRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // Returns missing agents, excluded answer engines and source, "none" disabling since an empty value is refilled
    public function compare(): array
    {
        $source = trim((string) $this->configService->get('seo-robots-ai-crawlers-source'));
        if ('' === $source || self::NO_SOURCE === strtolower($source)) {
            return ['missing' => [], 'answerEngines' => [], 'source' => null];
        }

        $current = $this->currentAgents();
        $missing = [];
        $answerEngines = [];

        foreach ($this->aiCrawlerListClient->fetch($source) as $agent) {
            if ($this->holds($current, $agent)) {
                continue;
            }

            if ($this->holds(self::ANSWER_ENGINES, $agent)) {
                $answerEngines[] = $agent;

                continue;
            }

            $missing[] = $agent;
        }

        return ['missing' => $missing, 'answerEngines' => $answerEngines, 'source' => $source];
    }

    // Adds agents without ever removing site-added or upstream-dropped names
    public function apply(array $agents): array
    {
        $updated = $this->currentAgents();
        foreach ($agents as $agent) {
            if (!$this->holds($updated, $agent)) {
                $updated[] = $agent;
            }
        }

        sort($updated, \SORT_FLAG_CASE | \SORT_STRING);

        $config = $this->configRepository->findOneBySlug('seo-robots-ai-crawlers');
        if (null === $config) {
            throw new \RuntimeException('The "seo-robots-ai-crawlers" config is missing, run c975l:config:load-all first.');
        }

        $config->setValue((string) json_encode($updated));
        $config->setModification(new \DateTime());
        $this->entityManager->persist($config);
        $this->entityManager->flush();

        // The generated robots.txt is built from the cached configs, so a list updated behind the cache would only take effect on the next clear
        $this->configService->invalidateCache();

        return $updated;
    }

    // @return list<string>
    private function currentAgents(): array
    {
        $agents = $this->configService->get('seo-robots-ai-crawlers');

        if (!is_array($agents)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (mixed $agent): string => is_string($agent) ? trim($agent) : '',
            $agents
        )));
    }

    // Matches user agents case-insensitively, as crawlers do, to avoid duplicates
    private function holds(array $agents, string $agent): bool
    {
        return array_any($agents, fn ($known) => 0 === strcasecmp($known, $agent));
    }
}
