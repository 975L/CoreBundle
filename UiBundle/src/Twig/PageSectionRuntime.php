<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Model\PageSection;
use c975L\UiBundle\Registry\PageSectionRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

// Draws the sections providers add to a page holding no keyed list of its own (a product, a campaign): the page names its slots, each call prints the sections coming after that slot, and the closing call without a slot prints the rest
class PageSectionRuntime implements RuntimeExtensionInterface
{
    /** @var array<string, list<PageSection>> */
    private array $sections = [];

    /** @var array<string, list<string>> */
    private array $slots = [];

    public function __construct(
        private readonly PageSectionRegistry $registry,
        private readonly Environment $twig,
        private readonly RequestStack $requestStack,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale = 'en',
    ) {
    }

    // The sections coming after that slot, or with no slot those coming after nothing or after a slot the page never named - so the closing call goes last
    public function sections(string $page, object $subject, ?string $after = null): string
    {
        $id = $page . '_' . spl_object_id($subject);
        $this->sections[$id] ??= $this->registry->sectionsFor($page, $subject, $this->requestStack->getCurrentRequest()?->getLocale() ?? $this->defaultLocale);
        if (null !== $after) {
            $this->slots[$id][] = $after;
        }

        $html = '';
        foreach ($this->sections[$id] as $section) {
            if ($this->belongsTo($section, $after, $this->slots[$id] ?? [])) {
                $html .= $this->twig->render('@c975LUi/page_section/section.html.twig', ['section' => $section, 'subject' => $subject]);
            }
        }

        return $html;
    }

    // Whether a section is printed by the call for that slot
    /** @param list<string> $slots */
    private function belongsTo(PageSection $section, ?string $after, array $slots): bool
    {
        if (null !== $after) {
            return $section->after === $after;
        }

        return null === $section->after || !in_array($section->after, $slots, true);
    }
}
