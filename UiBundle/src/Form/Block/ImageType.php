<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Form\Block;

use Symfony\Component\Form\FormBuilderInterface;

// No fields: display metadata (alt, caption, size, css classes) now lives on the Media entity itself, via MediaUploadType
class ImageType extends AbstractBlockType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
    }
}
