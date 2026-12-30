<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Twig;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Service\LegalDocument;
use c975L\UiBundle\Service\LegalModelCatalog;
use c975L\UiBundle\Service\LegalModelPlaceholders;
use c975L\UiBundle\Service\LegalModelRenderer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

// Legal documents on a page stop here: the PDF is drawn by LegalDocument::pdf() with "c975l.legal", and PDF templates do not call these functions
class LegalModelExtension
{
    public function __construct(
        private readonly LegalModelRenderer $renderer,
        private readonly LegalDocument $legalDocument,
        private readonly LegalModelPlaceholders $placeholders,
        private readonly RequestStack $requestStack,
        #[Autowire(service: 'html_sanitizer.sanitizer.c975l.rich')]
        private readonly HtmlSanitizerInterface $sanitizer,
    ) {
    }

    // The site's own data inside a model - resolved on the spot, or written as a %marker% while the customization screen is collecting the model's units (see LegalModelPlaceholders)
    #[AsTwigFunction('legal_var', isSafe: ['html'])]
    public function legalVar(string $slug): string
    {
        return $this->placeholders->value($slug);
    }

    // Renders a "legal_model" block: its model, in the request's locale, with its own customization applied
    #[AsTwigFunction('legal_model', isSafe: ['html'])]
    public function legalModel(Block $block): string
    {
        $data = $block->getData();

        return $this->legalModelHtml(
            (string) ($data['model'] ?? ''),
            $data['latestUpdate'] ?? null,
            (array) ($data['customization'] ?? []),
        );
    }

    // The site's copy of a legal document, rewritten by a "legal_model" block or shipped as is, read by every page, file and attachment (see LegalDocument)
    #[AsTwigFunction('legal_document_html', isSafe: ['html'])]
    public function legalDocumentHtml(string $model, ?string $locale = null): string
    {
        return $this->sanitizer->sanitize($this->legalDocument->html(
            $model,
            $locale ?? $this->requestStack->getCurrentRequest()?->getLocale() ?? LegalModelCatalog::FALLBACK_LOCALE,
        ));
    }

    // The same document from a model identifier, for apps rendering legal pages from their own template without page management; any delta is the caller's own
    #[AsTwigFunction('legal_model_html', isSafe: ['html'])]
    public function legalModelHtml(string $model, ?string $latestUpdate = null, array $customization = [], ?string $locale = null): string
    {
        return $this->sanitizer->sanitize($this->renderer->render(
            $model,
            $latestUpdate,
            $customization,
            $locale ?? $this->requestStack->getCurrentRequest()?->getLocale() ?? LegalModelCatalog::FALLBACK_LOCALE,
        ));
    }
}
