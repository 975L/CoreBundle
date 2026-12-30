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

// Shared honeypot and timing anti-bot check for all public forms, with a rotating honeypot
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

    // Honeypot, taken off-screen by a class: a non-empty value means a bot filled everything $request is nullable, a caller outside a live HTTP request skipping the honeypot rather than crashing
    public function addHoneypotField(FormBuilderInterface $builder, ?Request $request): void
    {
        if (null === $request) {
            return;
        }

        $label = $this->honeypotLabel($request);

        $builder->add($this->honeypotFieldName($request), null, [
            'label' => $label,
            // Random decoy label, kept out of translation so no missing keys are reported
            'translation_domain' => false,
            // Hidden by a neutral class, as a nonce CSP ignores style attributes and "honeypot" would be greppable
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

    // Records display time; call just before rendering, after handling any submission
    public function startTimer(Request $request, string $sessionKey): void
    {
        $session = $request->getSession();
        if (null === $session->get($sessionKey)) {
            $session->set($sessionKey, time());
        }
    }

    // POST with a session but no timed display (second tab, expiry), so the form is shown back instead of dropped
    public function isUntimed(Request $request, string $sessionKey): bool
    {
        return $request->hasPreviousSession() && null === $request->getSession()->get($sessionKey);
    }

    // Silently flags bots (no session and display, honeypot, too fast, denied domain); check before handleRequest()
    public function isSuspicious(Request $request, string $formName, string $sessionKey, ?int $minDelay = null, bool $checkSender = true): bool
    {
        $session = $request->getSession();
        $startedAt = $session->get($sessionKey);
        $session->remove($sessionKey);

        // No display and no session means the form was never loaded; with a session isUntimed() informs the visitor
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
