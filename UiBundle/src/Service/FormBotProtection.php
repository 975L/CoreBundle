<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\Request;

// Shared honeypot + submission-timing anti-bot check, used by every public form that needs it (contact, registration, reset-password request...) so the heuristic lives in one place instead of being copy-pasted into each Form/Controller pair. Merges what used to be two separate implementations (c975L\SiteBundle\Service\FormBotProtection - fixed field name - and c975L\ContactFormBundle\Service\ContactFormService's own rotating honeypot) into one, keeping the rotating behavior.
class FormBotProtection
{
    private const string SESSION_HONEYPOT_FIELD = 'ui_honeypot_field';
    private const string SESSION_HONEYPOT_LABEL = 'ui_honeypot_label';

    private const array HONEYPOT_NAME_PREFIXES = ['user', 'account', 'client', 'contact', 'person', 'profile'];
    private const array HONEYPOT_NAME_SUFFIXES = ['name', 'info', 'data', 'field', 'input', 'details'];

    private const array HONEYPOT_LABELS = [
        'Company website',
        'Your website',
        'Organization',
        'Department',
        'Job title',
        'Phone number',
        'Address',
        'City',
        'Postal code',
        'Country',
        'Fax number',
    ];

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly ?SenderDenylist $senderDenylist = null,
    ) {
    }

    // Reads $sessionKey from session, lazily computing and stashing it via $generate() on first access - shared by honeypotFieldName()/honeypotLabel() below
    private function pickOnce(Request $request, string $sessionKey, callable $generate): string
    {
        $session = $request->getSession();
        if (null === $session->get($sessionKey)) {
            $session->set($sessionKey, $generate());
        }

        return $session->get($sessionKey);
    }

    // Picks a honeypot field name for this session, stable across the form's display/submit round-trip - harder for a bot to pattern-match across every site built on this than a single fixed field name
    public function honeypotFieldName(Request $request): string
    {
        return $this->pickOnce(
            $request,
            self::SESSION_HONEYPOT_FIELD,
            static fn (): string => self::HONEYPOT_NAME_PREFIXES[array_rand(self::HONEYPOT_NAME_PREFIXES)] . '_' . self::HONEYPOT_NAME_SUFFIXES[array_rand(self::HONEYPOT_NAME_SUFFIXES)]
        );
    }

    // Picks the honeypot field's visible label for this session, alongside honeypotFieldName()
    public function honeypotLabel(Request $request): string
    {
        return $this->pickOnce(
            $request,
            self::SESSION_HONEYPOT_LABEL,
            static fn (): string => self::HONEYPOT_LABELS[array_rand(self::HONEYPOT_LABELS)]
        );
    }

    // Honeypot, taken off-screen by a class: a non-empty value means a bot filled everything
    // $request is nullable, a caller outside a live HTTP request skipping the honeypot rather than crashing
    public function addHoneypotField(FormBuilderInterface $builder, ?Request $request): void
    {
        if (null === $request) {
            return;
        }

        $label = $this->honeypotLabel($request);

        $builder->add($this->honeypotFieldName($request), null, [
            'label' => $label,
            // The label is a decoy picked at random from HONEYPOT_LABELS, never seen by a human and meaningless to translate - without this, the form theme hands it to the translator, which reports one missing key per label the honeypot happens to pick (see ConfigBundle's c975l:dev-profile:run, which is what surfaced it)
            'translation_domain' => false,
            // A class, never the "style" attribute it used to be: a nonce-based style-src makes 'unsafe-inline' a no-op, and no nonce can ever authorize an attribute - the two rules were dropped and the decoy field showed up in the middle of the form, asking every visitor for a "Department" (see sass/_forms.scss).
            // The class name says nothing on purpose - it travels in the compiled stylesheet, where "honeypot" would be one grep away for the very scripts this is meant to catch, and the field's own name and label are already drawn at random per session
            'label_attr' => ['class' => 'ui-field-aside'],
            'required' => false,
            'mapped' => false,
            'data' => '',
            'row_attr' => ['class' => 'ui-field-aside'],
            'attr' => [
                'placeholder' => $label,
                'autocomplete' => 'off',
                'tabindex' => '-1',
                'aria-hidden' => 'true',
            ],
        ]);
    }

    // Timestamps when the form was displayed, to later measure how fast it was filled - call right before rendering the form, after any submission was handled, so a form re-displayed after a validation error is timed from that display
    public function startTimer(Request $request, string $sessionKey): void
    {
        $session = $request->getSession();
        if (null === $session->get($sessionKey)) {
            $session->set($sessionKey, time());
        }
    }

    // Whether this POST has no display timed before it while the visitor holds a session: a second tab whose twin was already sent, a session expired while the visitor wrote. Asked before isSuspicious(), so the caller shows the form back, filled and with a word on why, rather than drop what a visitor typed - the action is never run, a bot gaining nothing
    public function isUntimed(Request $request, string $sessionKey): bool
    {
        return $request->hasPreviousSession() && null === $request->getSession()->get($sessionKey);
    }

    // Bot detection: a POST with no session cookie and no form displayed, honeypot field filled, form submitted faster than a human could fill it (site-form-delay, in seconds), or an e-mail address of a domain SenderDenylist refuses - $checkSender false for a form whose address is an existing account's (the password reset request), a domain denied since never locking its owner out. Reads the honeypot straight off the raw request, so the caller checks this before handleRequest() and skips validation entirely for a suspicious submission - silently, with no hint to the bot. The timer is consumed, the honeypot stays the same for the whole session so a form re-displayed after an error keeps its field. $minDelay overrides site-form-delay for a form filled in faster than most by design (a single url pasted in)
    public function isSuspicious(Request $request, string $formName, string $sessionKey, ?int $minDelay = null, bool $checkSender = true): bool
    {
        $session = $request->getSession();
        $startedAt = $session->get($sessionKey);
        $session->remove($sessionKey);

        // No display before it and no session either: it never went through the form, and costs nothing more than this check. With a session, the caller's isUntimed() tells the visitor, and a caller not asking it lets the submission through
        if (null === $startedAt && !$request->hasPreviousSession()) {
            return true;
        }

        $submitted = $request->request->all($formName);
        $honeypotValue = $submitted[$this->honeypotFieldName($request)] ?? null;

        // Whatever "site-form-delay" holds, unless the form sets its own: the entry ships with its own value, an empty one leaves the honeypot alone to answer
        $formDelay = $minDelay ?? (int) $this->configService->get('site-form-delay');

        return !empty($honeypotValue)
            || (time() - (int) $startedAt) < $formDelay
            || ($checkSender && $this->hasDeniedSender($submitted));
    }

    // Whether a submitted value is an address of a denied domain, read off the raw values like the honeypot: the field's type is the form's business, an address is recognised by its shape
    private function hasDeniedSender(array $submitted): bool
    {
        if (null === $this->senderDenylist) {
            return false;
        }

        foreach ($submitted as $value) {
            $address = is_string($value) ? trim($value) : '';
            if (false !== filter_var($address, FILTER_VALIDATE_EMAIL) && $this->senderDenylist->isDenied(substr($address, strrpos($address, '@') + 1))) {
                return true;
            }
        }

        return false;
    }
}
