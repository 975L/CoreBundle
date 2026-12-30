<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Service\SiteLocales;
use c975L\UiBundle\Service\TranslationFormContext;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatableInterface;

// Shared language-screen plumbing for CRUD controllers, only the written content differing
class ContentLocaleScreen
{
    // What the language a screen is opened on is asked by - a word rather than a code ("?contenu=en"), the back office being read by whoever writes the site
    public const string PARAM = 'contenu';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly SiteLocales $siteLocales,
        private readonly ?TranslationFormContext $translationFormContext = null,
    ) {
    }

    // Editing language from the url, only a declared one, else the row's own screen
    /** @param list<string> $translatableLocales */
    public function locale(array $translatableLocales): ?string
    {
        $asked = (string) $this->requestStack->getCurrentRequest()?->query->get(self::PARAM);
        $locale = \in_array($asked, $translatableLocales, true) ? $asked : null;

        // Said once for the whole screen, which turns Donovan's toolbar under each field into a single "translate into" button stripping the [source] brackets
        if (null !== $locale) {
            $this->translationFormContext?->set($locale);
        }

        return $locale;
    }

    // Stages unmapped translation fields on POST_SUBMIT, so refused submits write nothing
    /**
     * @param list<string>                                 $fields the translatable field names, as the form names them
     * @param callable(object, array<string, mixed>): void $stage  what the owning bundle's own translator does with them
     */
    public function stageOnSubmit(FormBuilderInterface $builder, ?string $locale, array $fields, callable $stage): void
    {
        if (null === $locale) {
            return;
        }

        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event) use ($fields, $stage): void {
            $entity = $event->getData();
            if (!\is_object($entity)) {
                return;
            }

            $values = [];
            foreach ($fields as $field) {
                if ($event->getForm()->has($field)) {
                    $values[$field] = $event->getForm()->get($field)->getData();
                }
            }

            $stage($entity, $values);
        });
    }

    // What the language tabs at the top of an edit screen need: the languages offered, the one being written, and where each of them opens that very same row
    /**
     * @param class-string $crudController
     * @param list<string> $translatableLocales
     */
    public function addParameters(KeyValueStore $responseParameters, string $crudController, int | string $entityId, array $translatableLocales, ?string $locale): void
    {
        $urls = [];
        foreach ([null, ...$translatableLocales] as $each) {
            $urls[$each ?? ''] = $this->adminUrlGenerator
                ->setController($crudController)
                ->setAction(Action::EDIT)
                ->setEntityId($entityId)
                ->set(self::PARAM, $each)
                ->generateUrl();
        }

        $responseParameters->set('content_locales', $translatableLocales);
        $responseParameters->set('content_locale', $locale);
        $responseParameters->set('content_default_locale', $this->siteLocales->getDefaultLocale());
        $responseParameters->set('content_urls', $urls);
    }

    // Action opening the first language screen, only with several languages, label plain, stringable or translatable
    /** @param list<string> $translatableLocales */
    public function action(string $name, string | \Stringable | TranslatableInterface $label, string $icon, array $translatableLocales): Action
    {
        return Action::new($name, $label, $icon)
            ->linkToUrl(fn (object $entity): string => $this->adminUrlGenerator
                ->setAction(Action::EDIT)
                ->setEntityId($entity->getId())
                ->set(self::PARAM, $translatableLocales[0] ?? null)
                ->generateUrl());
    }
}
