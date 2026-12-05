<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\FormField;

// Seeds the "report" Form the report fold draws, so its labels are the admin's to word in every language and its fields theirs to add to, as the contact form's. No action: it is only ever served by its own route (see ReportController), which knows what is reported, never by the generic form route
class ReportFormSeeder
{
    public const string FORM_NAME = 'report';

    // The two fields a report reads by name, every other one an administrator adds landing under its label after the message
    public const string MESSAGE_FIELD = 'message';
    public const string EMAIL_FIELD = 'email';

    // The two fields every report reads, an address asked only for an answer and therefore optional
    private const array CORE_FIELDS = [
        'fr' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Qu\'est-ce qui ne va pas ?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Votre e-mail, seulement si vous souhaitez une réponse', null, false],
        ],
        'en' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'What is wrong?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Your e-mail, only if you would like an answer', null, false],
        ],
        'es' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, '¿Qué falla?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Su correo electrónico, solo si desea una respuesta', null, false],
        ],
    ];

    public function __construct(
        private readonly FormSeeder $formSeeder,
    ) {
    }

    // Queues the form when the site does not have it yet, an existing one left as its admin made it; the caller flushes, then writes the queued translations
    public function ensure(): void
    {
        $this->formSeeder->ensureForm(self::FORM_NAME, self::CORE_FIELDS);
    }
}
