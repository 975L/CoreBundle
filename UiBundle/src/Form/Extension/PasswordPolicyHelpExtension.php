<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Extension;

use c975L\UiBundle\Validator\Constraints\PasswordPolicy;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Contracts\Translation\TranslatorInterface;

// Says the password rule under every field that enforces it, before the first refusal: read off the constraint, so a form a site wrote or copied from the scaffold shows it too
class PasswordPolicyHelpExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getExtendedTypes(): iterable
    {
        return [PasswordType::class];
    }

    // Translated here, the field's own domain being another one or none; a help the form gives itself is kept
    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        if (null === ($options['help'] ?? null) && array_any($options['constraints'] ?? [], static fn (object $constraint): bool => $constraint instanceof PasswordPolicy)) {
            $view->vars['help'] = $this->translator->trans('text.password_help', [], 'ui');
        }
    }
}
