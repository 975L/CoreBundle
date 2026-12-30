<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Contract\EmailAttachmentProviderInterface;
use c975L\UiBundle\Model\EmailAttachment;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

// Offers published legal models as email attachments, since a link isn't a "durable medium" (art. L221-13)
class LegalDocumentAttachmentProvider implements EmailAttachmentProviderInterface
{
    // Namespaced so a kind is read at a glance in a template's row, and so a shop's "invoice" can never collide with a document of ours
    private const string PREFIX = 'legal:';

    public function __construct(
        private readonly LegalModelCatalog $legalModelCatalog,
        private readonly LegalDocument $legalDocument,
        private readonly TranslatorInterface $translator,
        private readonly SluggerInterface $slugger,
        #[Autowire(param: 'kernel.default_locale')]
        private readonly string $defaultLocale = 'en',
    ) {
    }

    public function getAttachmentKinds(): array
    {
        $kinds = [];
        foreach ($this->legalModelCatalog->all() as $model) {
            $kinds[self::PREFIX . $model] = t($this->legalModelCatalog->label($model), [], 'ui');
        }

        return $kinds;
    }

    public function createAttachment(string $kind, array $context): ?EmailAttachment
    {
        $model = substr($kind, \strlen(self::PREFIX));

        if (!str_starts_with($kind, self::PREFIX) || !$this->legalModelCatalog->has($model)) {
            return null;
        }

        $locale = $context['locale'] ?? null;
        $locale = \is_string($locale) && '' !== $locale ? $locale : $this->defaultLocale;

        return new EmailAttachment($this->filename($model, $locale), $this->legalDocument->pdf($model, $locale));
    }

    // What the recipient sees the file called, in their own language: "conditions-generales-de-vente.pdf" and not "france-terms-of-sales.pdf"
    private function filename(string $model, string $locale): string
    {
        $label = $this->translator->trans($this->legalModelCatalog->label($model), [], 'ui', $locale);

        return $this->slugger->slug($label, '-', $locale)->lower() . '.pdf';
    }
}
