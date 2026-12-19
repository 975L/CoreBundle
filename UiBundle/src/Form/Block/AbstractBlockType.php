<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

// Base of a block kind's form: the data is the block's own array, its labels read in the domain of the bundle shipping it
abstract class AbstractBlockType extends AbstractType
{
    protected const string TRANSLATION_DOMAIN = 'ui';

    // Sets the array data and the translation domain every block form shares
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'translation_domain' => static::TRANSLATION_DOMAIN,
        ]);
    }
}
