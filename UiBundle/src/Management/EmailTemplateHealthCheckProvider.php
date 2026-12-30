<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Management\HealthCheckProviderInterface;
use c975L\UiBundle\Registry\EmailTemplateProviderRegistry;
use c975L\UiBundle\Repository\EmailTemplateRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

// Checks transactional emails can be sent: a missing row only loses editing, an emptied one sends an empty email
class EmailTemplateHealthCheckProvider implements HealthCheckProviderInterface
{
    public const string KIND = 'email-template';

    public function __construct(
        private readonly EmailTemplateProviderRegistry $emailTemplateProviderRegistry,
        private readonly EmailTemplateRepository $emailTemplateRepository,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale,
        /** @var string[] */
        #[Autowire(param: 'kernel.enabled_locales')]
        private readonly array $enabledLocales = [],
    ) {
    }

    public function getKind(): string
    {
        return self::KIND;
    }

    public function runChecks(): array
    {
        $declared = $this->emailTemplateProviderRegistry->getDeclaredTemplates();
        if ([] === $declared) {
            return [];
        }

        $existing = [];
        foreach ($this->emailTemplateRepository->findAll() as $emailTemplate) {
            $existing[$emailTemplate->getName() . '|' . $emailTemplate->getLocale()] = \count($emailTemplate->getBlocks());
        }

        $results = [];
        foreach ($declared as $name => $blocksByLocale) {
            foreach ($this->localesFor($blocksByLocale) as $locale) {
                $results[] = $this->check($name, $locale, $existing[$name . '|' . $locale] ?? null);
            }
        }

        return $results;
    }

    // Expected email languages: the site's own plus enabled ones the bundle actually wrote
    /**
     * @param array<string, list<array<int, ?string>>> $blocksByLocale
     *
     * @return string[]
     */
    private function localesFor(array $blocksByLocale): array
    {
        $locales = [$this->defaultLocale];
        foreach ($this->enabledLocales as $locale) {
            if (isset($blocksByLocale[$locale])) {
                $locales[] = $locale;
            }
        }

        return array_unique($locales);
    }

    /** @return array<string, mixed> */
    private function check(string $name, string $locale, ?int $blocks): array
    {
        $label = $name . ' (' . $locale . ')';

        // Missing row is only a warning: the email still sends from the seeded wording but can't be edited
        if (null === $blocks) {
            return [
                'url' => $name . '|' . $locale,
                'label' => $label,
                'status' => HealthCheckResult::STATUS_WARNING,
                'summary' => 'No row in this language: the email goes out with the wording its bundle declares, and cannot be edited here - run c975l:ui:email-templates:ensure',
                'details' => ['name' => $name, 'locale' => $locale],
            ];
        }

        // There, but empty: an admin emptied it, or it was seeded for a language its bundle ships no wording for. The envelope leaves, the page inside is blank
        if (0 === $blocks) {
            return [
                'url' => $name . '|' . $locale,
                'label' => $label,
                'status' => HealthCheckResult::STATUS_WARNING,
                'summary' => 'This template holds no block, so the email goes out empty',
                'details' => ['name' => $name, 'locale' => $locale],
            ];
        }

        return [
            'url' => $name . '|' . $locale,
            'label' => $label,
            'status' => HealthCheckResult::STATUS_OK,
            'summary' => $blocks . ' block(s)',
            'details' => ['name' => $name, 'locale' => $locale, 'blocks' => $blocks],
        ];
    }
}
