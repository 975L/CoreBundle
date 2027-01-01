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

// Seeds the "report" Form, editable by the admin, with no action as only ReportController serves it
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
        'pt' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'O que é que não está bem?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'O seu email, apenas se quiser uma resposta', null, false],
        ],
        'it' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Che cosa non va?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'La tua email, solo se desideri una risposta', null, false],
        ],
        'no' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Hva er galt?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'E-postadressen din, bare hvis du ønsker svar', null, false],
        ],
        'sv' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Vad är det som är fel?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Din e-postadress, bara om du vill ha ett svar', null, false],
        ],
        'nl' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Wat is er mis?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Uw e-mailadres, alleen als u een antwoord wilt', null, false],
        ],
        'de' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Was stimmt nicht?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Ihre E-Mail-Adresse, nur wenn Sie eine Antwort wünschen', null, false],
        ],
        'fi' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Mikä on vialla?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Sähköpostiosoitteesi, vain jos haluat vastauksen', null, false],
        ],
        'da' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Hvad er der galt?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Din e-mail, kun hvis du ønsker et svar', null, false],
        ],
        'pl' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Co jest nie tak?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Twój e-mail, tylko jeśli chcesz otrzymać odpowiedź', null, false],
        ],
        'el' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Ποιο είναι το πρόβλημα;', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Το email σας, μόνο αν θέλετε απάντηση', null, false],
        ],
        'cs' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Co je špatně?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Váš e-mail, jen pokud si přejete odpověď', null, false],
        ],
        'hu' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Mi a probléma?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Az Ön e-mail-címe, csak ha választ szeretne kapni', null, false],
        ],
        'ro' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Ce nu este în regulă?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'E-mailul dumneavoastră, doar dacă doriți un răspuns', null, false],
        ],
        'sk' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Čo nie je v poriadku?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Váš e-mail, iba ak chcete odpoveď', null, false],
        ],
        'bg' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Какво не е наред?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Вашият имейл, само ако желаете отговор', null, false],
        ],
        'hr' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Što nije u redu?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Vaša adresa e-pošte, samo ako želite odgovor', null, false],
        ],
        'sl' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Kaj je narobe?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Vaš e-poštni naslov, samo če želite odgovor', null, false],
        ],
        'et' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Mis on valesti?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Teie e-posti aadress, ainult kui soovite vastust', null, false],
        ],
        'lv' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Kas nav kārtībā?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Jūsu e-pasts, tikai ja vēlaties saņemt atbildi', null, false],
        ],
        'lt' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Kas negerai?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Jūsų el. paštas, tik jei norite sulaukti atsakymo', null, false],
        ],
        'is' => [
            self::MESSAGE_FIELD => [FormField::TYPE_TEXTAREA, 'Hvað er að?', null],
            self::EMAIL_FIELD => [FormField::TYPE_EMAIL, 'Netfangið þitt, aðeins ef þú vilt fá svar', null, false],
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
