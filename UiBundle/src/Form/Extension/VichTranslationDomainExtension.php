<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Vich\UploaderBundle\Form\Type\VichImageType;

// Sets Vich's delete and download labels to its own domain, else raw keys show in the admin; both types need it
class VichTranslationDomainExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [VichFileType::class, VichImageType::class];
    }

    // Defaults only: a field naming its own domain, and the download label resolved from the stored originalName (domain false, plain text), both still win
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'delete_label_translation_domain' => 'messages',
            'download_label_translation_domain' => 'messages',
        ]);
    }
}
