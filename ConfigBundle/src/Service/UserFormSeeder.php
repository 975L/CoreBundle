<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use c975L\ConfigBundle\Command\UsersCleanupCommand;
use c975L\ConfigBundle\Security\LoginCode;
use c975L\UiBundle\Contract\EmailTemplateProviderInterface;
use c975L\UiBundle\Entity\EmailBlock;
use c975L\UiBundle\Entity\FormField;
use c975L\UiBundle\Service\FormSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

// Seeds the "register" and "reset_password_request" Forms and their emails here, for apps without SiteBundle; idempotent
class UserFormSeeder implements EmailTemplateProviderInterface
{
    // The forgot-password action, whose address is an existing account, so FormController lets it past SenderDenylist
    public const string RESET_PASSWORD_REQUEST_ACTION = 'reset_password_request';

    // name => [type, label, url] per locale, literal labels picked once for kernel.default_locale; "cgu" url is that locale's terms page
    private const array REGISTER_CORE_FIELDS = [
        'fr' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Mot de passe', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'J\'accepte les [conditions générales d\'utilisation]', '/pages/conditions-generales-d-utilisation'],
        ],
        'en' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Password', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'I accept the [terms of use]', '/pages/terms-of-use'],
        ],
        'es' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Contraseña', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Acepto las [condiciones de uso]', '/pages/condiciones-de-uso'],
        ],
        'pt' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Palavra-passe', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Aceito as [condições gerais de utilização]', '/pages/condicoes-gerais-de-utilizacao'],
        ],
        'it' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Password', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Accetto le [condizioni generali d\'uso]', '/pages/condizioni-generali-d-uso'],
        ],
        'no' => [
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Passord', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Jeg godtar [bruksvilkårene]', '/pages/bruksvilkar'],
        ],
        'sv' => [
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Lösenord', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Jag godkänner de [allmänna användarvillkoren]', '/pages/allmanna-anvandarvillkor'],
        ],
        'nl' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Wachtwoord', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Ik ga akkoord met de [algemene gebruiksvoorwaarden]', '/pages/algemene-gebruiksvoorwaarden'],
        ],
        'de' => [
            'email' => [FormField::TYPE_EMAIL, 'E-Mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Passwort', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Ich akzeptiere die [Allgemeinen Nutzungsbedingungen]', '/pages/allgemeine-nutzungsbedingungen'],
        ],
        'fi' => [
            'email' => [FormField::TYPE_EMAIL, 'Sähköposti', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Salasana', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Hyväksyn [käyttöehdot]', '/pages/kayttoehdot'],
        ],
        'da' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Adgangskode', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Jeg accepterer [brugsvilkårene]', '/pages/brugsvilkar'],
        ],
        'pl' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Hasło', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Akceptuję [regulamin]', '/pages/regulamin'],
        ],
        'el' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Κωδικός πρόσβασης', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Αποδέχομαι τους [Όρους χρήσης]', '/pages/oroi-khrisis'],
        ],
        'cs' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Heslo', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Souhlasím s [Podmínkami používání]', '/pages/podminky-pouzivani'],
        ],
        'hu' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Jelszó', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Elfogadom a [Felhasználási feltételeket]', '/pages/felhasznalasi-feltetelek'],
        ],
        'ro' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Parolă', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Accept [condițiile generale de utilizare]', '/pages/conditii-generale-de-utilizare'],
        ],
        'sk' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Heslo', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Súhlasím s [podmienkami používania]', '/pages/podmienky-pouzivania'],
        ],
        'bg' => [
            'email' => [FormField::TYPE_EMAIL, 'Имейл', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Парола', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Приемам [Общите условия за ползване]', '/pages/obshti-usloviya-za-polzvane'],
        ],
        'hr' => [
            'email' => [FormField::TYPE_EMAIL, 'E-pošta', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Lozinka', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Prihvaćam [uvjete korištenja]', '/pages/uvjeti-koristenja'],
        ],
        'sl' => [
            'email' => [FormField::TYPE_EMAIL, 'E-pošta', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Geslo', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Sprejemam [pogoje uporabe]', '/pages/pogoji-uporabe'],
        ],
        'et' => [
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Parool', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Nõustun [kasutustingimustega]', '/pages/kasutustingimused'],
        ],
        'lv' => [
            'email' => [FormField::TYPE_EMAIL, 'E-pasts', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Parole', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Piekrītu [lietošanas noteikumiem]', '/pages/lietosanas-noteikumi'],
        ],
        'lt' => [
            'email' => [FormField::TYPE_EMAIL, 'El. paštas', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Slaptažodis', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Sutinku su [naudojimo sąlygomis]', '/pages/naudojimo-salygos'],
        ],
        'is' => [
            'email' => [FormField::TYPE_EMAIL, 'Netfang', null],
            'plainPassword' => [FormField::TYPE_PASSWORD_REPEATED, 'Lykilorð', null],
            'cgu' => [FormField::TYPE_CHECKBOX, 'Ég samþykki [notkunarskilmálana]', '/pages/notkunarskilmalar'],
        ],
    ];

    // Links under the register button for existing or forgetful users; "/login" and a default page, a missing page leaving a dead link
    private const array REGISTER_LINKS = [
        'fr' => [
            ['label' => 'J\'ai déjà un compte, me connecter', 'url' => '/login'],
            ['label' => 'Mot de passe oublié ?', 'url' => '/pages/mot-de-passe-oublie'],
        ],
        'en' => [
            ['label' => 'I already have an account, sign in', 'url' => '/login'],
            ['label' => 'Forgot your password?', 'url' => '/pages/forgot-password'],
        ],
        'es' => [
            ['label' => 'Ya tengo una cuenta, iniciar sesión', 'url' => '/login'],
            ['label' => '¿Ha olvidado su contraseña?', 'url' => '/pages/contrasena-olvidada'],
        ],
        'pt' => [
            ['label' => 'Já tenho uma conta, iniciar sessão', 'url' => '/login'],
            ['label' => 'Esqueceu-se da palavra-passe?', 'url' => '/pages/esqueceu-se-da-palavra-passe'],
        ],
        'it' => [
            ['label' => 'Ho già un account, accedi', 'url' => '/login'],
            ['label' => 'Password dimenticata?', 'url' => '/pages/password-dimenticata'],
        ],
        'no' => [
            ['label' => 'Jeg har allerede en konto, logg inn', 'url' => '/login'],
            ['label' => 'Glemt passord?', 'url' => '/pages/glemt-passord'],
        ],
        'sv' => [
            ['label' => 'Jag har redan ett konto, logga in', 'url' => '/login'],
            ['label' => 'Glömt lösenordet?', 'url' => '/pages/glomt-losenordet'],
        ],
        'nl' => [
            ['label' => 'Ik heb al een account, inloggen', 'url' => '/login'],
            ['label' => 'Wachtwoord vergeten?', 'url' => '/pages/wachtwoord-vergeten'],
        ],
        'de' => [
            ['label' => 'Ich habe bereits ein Konto, anmelden', 'url' => '/login'],
            ['label' => 'Passwort vergessen?', 'url' => '/pages/passwort-vergessen'],
        ],
        'fi' => [
            ['label' => 'Minulla on jo tili, kirjaudu sisään', 'url' => '/login'],
            ['label' => 'Unohtuiko salasana?', 'url' => '/pages/unohtuiko-salasana'],
        ],
        'da' => [
            ['label' => 'Jeg har allerede en konto, log ind', 'url' => '/login'],
            ['label' => 'Glemt adgangskoden?', 'url' => '/pages/glemt-adgangskode'],
        ],
        'pl' => [
            ['label' => 'Mam już konto, zaloguj się', 'url' => '/login'],
            ['label' => 'Nie pamiętasz hasła?', 'url' => '/pages/nie-pamietam-hasla'],
        ],
        'el' => [
            ['label' => 'Έχω ήδη λογαριασμό, σύνδεση', 'url' => '/login'],
            ['label' => 'Ξεχάσατε τον κωδικό πρόσβασης;', 'url' => '/pages/xekhasmenos-kodhikos-prosvasis'],
        ],
        'cs' => [
            ['label' => 'Už mám účet, přihlásit se', 'url' => '/login'],
            ['label' => 'Zapomenuté heslo?', 'url' => '/pages/zapomenute-heslo'],
        ],
        'hu' => [
            ['label' => 'Már van fiókom, bejelentkezem', 'url' => '/login'],
            ['label' => 'Elfelejtette a jelszavát?', 'url' => '/pages/elfelejtett-jelszo'],
        ],
        'ro' => [
            ['label' => 'Am deja un cont, conectare', 'url' => '/login'],
            ['label' => 'Ați uitat parola?', 'url' => '/pages/parola-uitata'],
        ],
        'sk' => [
            ['label' => 'Už mám účet, prihlásiť sa', 'url' => '/login'],
            ['label' => 'Zabudli ste heslo?', 'url' => '/pages/zabudnute-heslo'],
        ],
        'bg' => [
            ['label' => 'Вече имам акаунт, вход', 'url' => '/login'],
            ['label' => 'Забравена парола?', 'url' => '/pages/zabravena-parola'],
        ],
        'hr' => [
            ['label' => 'Već imam račun, prijava', 'url' => '/login'],
            ['label' => 'Zaboravili ste lozinku?', 'url' => '/pages/zaboravljena-lozinka'],
        ],
        'sl' => [
            ['label' => 'Že imam račun, prijavi me', 'url' => '/login'],
            ['label' => 'Ste pozabili geslo?', 'url' => '/pages/pozabljeno-geslo'],
        ],
        'et' => [
            ['label' => 'Mul on juba konto, logi sisse', 'url' => '/login'],
            ['label' => 'Unustasite parooli?', 'url' => '/pages/unustasite-parooli'],
        ],
        'lv' => [
            ['label' => 'Man jau ir konts, pierakstīties', 'url' => '/login'],
            ['label' => 'Aizmirsāt paroli?', 'url' => '/pages/aizmirsta-parole'],
        ],
        'lt' => [
            ['label' => 'Jau turiu paskyrą, prisijungti', 'url' => '/login'],
            ['label' => 'Pamiršote slaptažodį?', 'url' => '/pages/pamirsote-slaptazodi'],
        ],
        'is' => [
            ['label' => 'Ég er með aðgang, skrá mig inn', 'url' => '/login'],
            ['label' => 'Gleymt lykilorð?', 'url' => '/pages/gleymt-lykilord'],
        ],
    ];

    // The way back out of the "I forgot my password" form, for a visitor who remembers it after all or who has no account yet
    private const array RESET_PASSWORD_REQUEST_LINKS = [
        'fr' => [
            ['label' => 'Retour à la connexion', 'url' => '/login'],
            ['label' => 'Créer un compte', 'url' => '/pages/creer-un-compte'],
        ],
        'en' => [
            ['label' => 'Back to sign in', 'url' => '/login'],
            ['label' => 'Create an account', 'url' => '/pages/register'],
        ],
        'es' => [
            ['label' => 'Volver al inicio de sesión', 'url' => '/login'],
            ['label' => 'Crear una cuenta', 'url' => '/pages/crear-una-cuenta'],
        ],
        'pt' => [
            ['label' => 'Voltar ao início de sessão', 'url' => '/login'],
            ['label' => 'Criar uma conta', 'url' => '/pages/criar-uma-conta'],
        ],
        'it' => [
            ['label' => 'Torna all\'accesso', 'url' => '/login'],
            ['label' => 'Crea un account', 'url' => '/pages/crea-un-account'],
        ],
        'no' => [
            ['label' => 'Tilbake til innloggingen', 'url' => '/login'],
            ['label' => 'Opprett en konto', 'url' => '/pages/opprett-en-konto'],
        ],
        'sv' => [
            ['label' => 'Tillbaka till inloggningen', 'url' => '/login'],
            ['label' => 'Skapa ett konto', 'url' => '/pages/skapa-ett-konto'],
        ],
        'nl' => [
            ['label' => 'Terug naar inloggen', 'url' => '/login'],
            ['label' => 'Account aanmaken', 'url' => '/pages/account-aanmaken'],
        ],
        'de' => [
            ['label' => 'Zurück zur Anmeldung', 'url' => '/login'],
            ['label' => 'Konto erstellen', 'url' => '/pages/konto-erstellen'],
        ],
        'fi' => [
            ['label' => 'Takaisin kirjautumiseen', 'url' => '/login'],
            ['label' => 'Luo tili', 'url' => '/pages/luo-tili'],
        ],
        'da' => [
            ['label' => 'Tilbage til login', 'url' => '/login'],
            ['label' => 'Opret en konto', 'url' => '/pages/opret-en-konto'],
        ],
        'pl' => [
            ['label' => 'Wróć do logowania', 'url' => '/login'],
            ['label' => 'Utwórz konto', 'url' => '/pages/utworz-konto'],
        ],
        'el' => [
            ['label' => 'Επιστροφή στη σύνδεση', 'url' => '/login'],
            ['label' => 'Δημιουργία λογαριασμού', 'url' => '/pages/dhimiouryia-logariasmou'],
        ],
        'cs' => [
            ['label' => 'Zpět na přihlášení', 'url' => '/login'],
            ['label' => 'Vytvořit účet', 'url' => '/pages/vytvorit-ucet'],
        ],
        'hu' => [
            ['label' => 'Vissza a bejelentkezéshez', 'url' => '/login'],
            ['label' => 'Fiók létrehozása', 'url' => '/pages/fiok-letrehozasa'],
        ],
        'ro' => [
            ['label' => 'Înapoi la conectare', 'url' => '/login'],
            ['label' => 'Creează un cont', 'url' => '/pages/creeaza-un-cont'],
        ],
        'sk' => [
            ['label' => 'Späť na prihlásenie', 'url' => '/login'],
            ['label' => 'Vytvoriť účet', 'url' => '/pages/vytvorit-ucet'],
        ],
        'bg' => [
            ['label' => 'Обратно към входа', 'url' => '/login'],
            ['label' => 'Създаване на акаунт', 'url' => '/pages/suzdavane-na-akaunt'],
        ],
        'hr' => [
            ['label' => 'Natrag na prijavu', 'url' => '/login'],
            ['label' => 'Izradi račun', 'url' => '/pages/izradi-racun'],
        ],
        'sl' => [
            ['label' => 'Nazaj na prijavo', 'url' => '/login'],
            ['label' => 'Ustvari račun', 'url' => '/pages/ustvari-racun'],
        ],
        'et' => [
            ['label' => 'Tagasi sisselogimise juurde', 'url' => '/login'],
            ['label' => 'Loo konto', 'url' => '/pages/loo-konto'],
        ],
        'lv' => [
            ['label' => 'Atpakaļ uz pierakstīšanos', 'url' => '/login'],
            ['label' => 'Izveidot kontu', 'url' => '/pages/izveidot-kontu'],
        ],
        'lt' => [
            ['label' => 'Grįžti į prisijungimą', 'url' => '/login'],
            ['label' => 'Sukurti paskyrą', 'url' => '/pages/sukurti-paskyra'],
        ],
        'is' => [
            ['label' => 'Aftur í innskráningu', 'url' => '/login'],
            ['label' => 'Stofna aðgang', 'url' => '/pages/stofna-adgang'],
        ],
    ];

    // Same shape, for the "reset_password_request" Form - see ResetPasswordRequestFormAction for the FormActionInterface key processing it
    private const array RESET_PASSWORD_REQUEST_CORE_FIELDS = [
        'fr' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
        ],
        'en' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
        ],
        'es' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
        ],
        'pt' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
        ],
        'it' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
        ],
        'no' => [
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
        ],
        'sv' => [
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
        ],
        'nl' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'de' => [
            'email' => [FormField::TYPE_EMAIL, 'E-Mail', null],
        ],
        'fi' => [
            'email' => [FormField::TYPE_EMAIL, 'Sähköposti', null],
        ],
        'da' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'pl' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'el' => [
            'email' => [FormField::TYPE_EMAIL, 'Email', null],
        ],
        'cs' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'hu' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'ro' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'sk' => [
            'email' => [FormField::TYPE_EMAIL, 'E-mail', null],
        ],
        'bg' => [
            'email' => [FormField::TYPE_EMAIL, 'Имейл', null],
        ],
        'hr' => [
            'email' => [FormField::TYPE_EMAIL, 'E-pošta', null],
        ],
        'sl' => [
            'email' => [FormField::TYPE_EMAIL, 'E-pošta', null],
        ],
        'et' => [
            'email' => [FormField::TYPE_EMAIL, 'E-post', null],
        ],
        'lv' => [
            'email' => [FormField::TYPE_EMAIL, 'E-pasts', null],
        ],
        'lt' => [
            'email' => [FormField::TYPE_EMAIL, 'El. paštas', null],
        ],
        'is' => [
            'email' => [FormField::TYPE_EMAIL, 'Netfang', null],
        ],
    ];

    // The account flow emails as blocks, sentences from the catalogue, admin rewrites never overwritten; urls resolved at send time
    /** @return array<string, array<string, list<array{0: string, 1: ?string, 2: ?string, 3: ?string, 4: ?string, 5: ?string}>>> */
    private function accountEmailBlocks(): array
    {
        $blocks = [];
        foreach ($this->catalogueLocales->shipping('config') as $locale) {
            $blocks[EmailVerifier::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_validation_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_validation_text', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.account_validation_button', $locale), '{{ signed_url }}'],
                [EmailBlock::TYPE_TEXT, null, null, '{{ expires_at }}', null, null],
            ];
            $blocks['password_reset'][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.password_reset_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.password_reset_text', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.password_reset_button', $locale), '{{ reset_url }}'],
                [EmailBlock::TYPE_TEXT, null, null, '{{ expires_at }}', null, null],
            ];
            $blocks[EmailChanger::CONFIRM_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_email_change_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_email_change_text', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.account_email_change_button', $locale), '{{ signed_url }}'],
                [EmailBlock::TYPE_TEXT, null, null, '{{ expires_at }}', null, null],
            ];
            $blocks[EmailChanger::NOTICE_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_email_changed_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_email_changed_text', $locale), null, null],
            ];
            $blocks[PasswordResetter::NOTICE_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_password_changed_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_password_changed_text', $locale), null, null],
            ];
            $blocks[LoginCode::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.login_code_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.login_code_text', $locale), null, null],
                [EmailBlock::TYPE_HEADING, '{{ code }}', EmailBlock::LEVEL_H2, null, null, null],
            ];
            $blocks[AccountApprover::REQUEST_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_approval_request_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_approval_request_text', $locale), null, null],
                [EmailBlock::TYPE_TEXT, null, null, '{{ name }} - {{ email }}', null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.account_approval_request_button', $locale), '{{ approve_url }}'],
            ];
            $blocks[AccountApprover::APPROVED_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_approved_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_approved_text', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.account_approved_button', $locale), '{{ login_url }}'],
            ];
            $blocks[UsersCleanupCommand::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.account_inactivity_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('label.account_inactivity_text', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.account_inactivity_button', $locale), '{{ login_url }}'],
                [EmailBlock::TYPE_TEXT, null, null, '{{ deadline }}', null, null],
            ];
            $blocks[InvitationSender::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.invitation_title', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->translator->trans('text.invitation_intro', ['%site%' => '{{ site }}'], 'config', $locale), null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('text.invitation_how', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.invitation_button', $locale), '{{ invitation_url }}'],
            ];
            $blocks[ChildInvitationService::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.child_invitation_title', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->translator->trans('text.child_invitation_intro', ['%pseudo%' => '{{ pseudo }}', '%parent%' => '{{ parent }}'], 'config', $locale), null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('text.child_invitation_how', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.child_invitation_button', $locale), '{{ invitation_url }}'],
            ];
            $blocks[ChildCreatedMailer::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->translator->trans('label.child_created_heading', ['%pseudo%' => '{{ pseudo }}'], 'config', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->translator->trans('text.child_created_how', ['%pseudo%' => '{{ pseudo }}'], 'config', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.child_created_button', $locale), '{{ login_url }}'],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('text.child_created_follow', $locale), null, null],
            ];
            $blocks[ChildRecoveryMailer::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.child_recovery_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->translator->trans('text.child_recovery_pseudos', ['%pseudos%' => '{{ pseudos }}'], 'config', $locale), null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('text.child_recovery_how', $locale), null, null],
                [EmailBlock::TYPE_BUTTON, null, null, null, $this->trans('label.children_manage', $locale), '{{ children_url }}'],
            ];
            $blocks[PasskeyNotifier::EMAIL_TEMPLATE][$locale] = [
                [EmailBlock::TYPE_HEADING, $this->trans('label.passkey_added_heading', $locale), EmailBlock::LEVEL_H1, null, null, null],
                [EmailBlock::TYPE_TEXT, null, null, $this->trans('text.passkey_added_email', $locale), null, null],
            ];
        }

        return $blocks;
    }

    private function trans(string $key, string $locale): string
    {
        return $this->translator->trans($key, [], 'config', $locale);
    }

    // The register Form's FormActionInterface key, the only thing identifying it, read by RegistrationStatusProvider
    public const string REGISTER_ACTION = 'register';

    public function __construct(
        private readonly FormSeeder $formSeeder,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
        private readonly CatalogueLocalesInterface $catalogueLocales,
    ) {
    }

    // Declared as well as seeded, for c975l:ui:email-templates:ensure to bring them to older sites and the health check to report missing ones
    public function getEmailTemplates(): array
    {
        return $this->accountEmailBlocks();
    }

    public function ensureRegisterForm(): void
    {
        $this->formSeeder->ensureForm('register', self::REGISTER_CORE_FIELDS, self::REGISTER_ACTION, linksByLocale: self::REGISTER_LINKS);
        $this->formSeeder->ensureEmailTemplate(EmailVerifier::EMAIL_TEMPLATE, $this->accountEmailBlocks()[EmailVerifier::EMAIL_TEMPLATE]);
    }

    public function ensureResetPasswordRequestForm(): void
    {
        $this->formSeeder->ensureForm('reset_password_request', self::RESET_PASSWORD_REQUEST_CORE_FIELDS, self::RESET_PASSWORD_REQUEST_ACTION, linksByLocale: self::RESET_PASSWORD_REQUEST_LINKS);
        $this->formSeeder->ensureEmailTemplate('password_reset', $this->accountEmailBlocks()['password_reset']);
    }

    // Both flows in one go, flushed - what a caller with nothing else to seed wants (see c975l:config:user-create); a caller batching several seeds calls the two methods above and flushes once itself
    public function ensureAll(): void
    {
        $this->ensureRegisterForm();
        $this->ensureResetPasswordRequestForm();
        $this->entityManager->flush();
    }
}
