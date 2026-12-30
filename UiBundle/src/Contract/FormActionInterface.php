<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Contract;

use c975L\UiBundle\Entity\Form;

// Implement to process a Form submission for the action key its bundle sets on Form::$action
interface FormActionInterface
{
    // The action key this provider handles, matched against Form::$action.
    public function getKey(): string;

    /**
     * @param array<string, mixed> $submittedData submitted value keyed by each FormField's own "name" (see FormField::getName())
     *
     * @return bool whether the submission was processed successfully
     */
    public function handle(Form $form, array $submittedData): bool;
}
