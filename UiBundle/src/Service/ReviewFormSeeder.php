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

// Seeds the "review" Form, with no action as only ReviewController serves it; the score comes from ReviewType
class ReviewFormSeeder
{
    public const string FORM_NAME = 'review';

    // The three fields a review reads by name, every other one an administrator adds going to the site in the notification and never published
    public const string NAME_FIELD = 'authorName';
    public const string EMAIL_FIELD = 'authorEmail';
    public const string COMMENT_FIELD = 'comment';

    private const array CORE_FIELDS = [
        'fr' => [
            self::NAME_FIELD => [FormField::TYPE_TEXT, 'Votre nom', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Votre courriel, jamais affiché : il sert uniquement à vous répondre', null],
            self::COMMENT_FIELD => [FormField::TYPE_TEXTAREA, 'Votre avis', null],
        ],
        'en' => [
            self::NAME_FIELD => [FormField::TYPE_TEXT, 'Your name', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Your e-mail, never displayed: it is only used to answer you', null],
            self::COMMENT_FIELD => [FormField::TYPE_TEXTAREA, 'Your review', null],
        ],
        'es' => [
            self::NAME_FIELD => [FormField::TYPE_TEXT, 'Su nombre', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Su correo electrónico, nunca se muestra: solo sirve para responderle', null],
            self::COMMENT_FIELD => [FormField::TYPE_TEXTAREA, 'Su opinión', null],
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
