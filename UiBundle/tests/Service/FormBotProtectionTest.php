<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Service\FormBotProtection;
use c975L\UiBundle\Service\SenderDenylist;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

// Merges what used to be c975L\SiteBundle\Service\FormBotProtection's tests (timing) and c975L\ContactFormBundle\Service\ContactFormService's own rotating-honeypot behavior (not previously unit-tested in isolation)
class FormBotProtectionTest extends TestCase
{
    private function requestWithSession(): Request
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }

    // A request carrying the session cookie, as a visitor who already loaded a page sends it
    private function requestWithOpenSession(): Request
    {
        $request = $this->requestWithSession();
        $request->cookies->set($request->getSession()->getName(), 'session-id');

        return $request;
    }

    // Simulates the raw submitted honeypot value, isSuspicious() reading it off the request directly
    private function setHoneypotValue(Request $request, string $formName, string $fieldName, string $value): void
    {
        $request->request->set($formName, [$fieldName => $value]);
    }

    public function testHoneypotFieldNameIsStableAcrossCalls(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));
        $request = $this->requestWithSession();

        $first = $botProtection->honeypotFieldName($request);

        $this->assertSame($first, $botProtection->honeypotFieldName($request));
    }

    public function testHoneypotFieldNameIsAPrefixSuffixCombination(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));

        $name = $botProtection->honeypotFieldName($this->requestWithSession());

        $this->assertMatchesRegularExpression(
            '/^(user|account|client|contact|person|profile)_(name|info|data|field|input|details)$/',
            $name
        );
    }

    public function testHoneypotLabelIsStableAcrossCalls(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));
        $request = $this->requestWithSession();

        $first = $botProtection->honeypotLabel($request);

        $this->assertSame($first, $botProtection->honeypotLabel($request));
    }

    public function testAddHoneypotFieldAddsUnmappedOffscreenField(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));
        $request = $this->requestWithSession();
        $expectedName = $botProtection->honeypotFieldName($request);
        $expectedLabel = $botProtection->honeypotLabel($request);

        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->expects($this->once())
            ->method('add')
            ->with(
                $expectedName,
                null,
                $this->callback(static fn (array $options): bool => $expectedLabel === $options['label']
                    // The decoy label must never reach the translator: it's picked at random and has no translation, which would be reported as a missing key on every form carrying the honeypot
                    && false === $options['translation_domain']
                    && false === $options['required']
                    && false === $options['mapped']
                    && '' === $options['data'])
            )
            ->willReturn($builder);

        $botProtection->addHoneypotField($builder, $request);
    }

    // Regression guard: outside a live HTTP request the honeypot is skipped, not a TypeError
    public function testAddHoneypotFieldDoesNothingWhenRequestIsNull(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));

        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->expects($this->never())->method('add');

        $botProtection->addHoneypotField($builder, null);
    }

    public function testStartTimerOnlySetsTimestampOnce(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));
        $request = $this->requestWithSession();

        $botProtection->startTimer($request, 'test_started_at');
        $firstTimestamp = $request->getSession()->get('test_started_at');

        $botProtection->startTimer($request, 'test_started_at');

        $this->assertSame($firstTimestamp, $request->getSession()->get('test_started_at'));
    }

    public function testIsSuspiciousWhenHoneypotFilled(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 3]]);

        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time() - 60);
        $request->getSession()->set('ui_honeypot_field', 'website');
        $this->setHoneypotValue($request, 'test_form', 'website', 'https://spam.example');

        $botProtection = new FormBotProtection($configService);

        $this->assertTrue($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));
    }

    public function testIsSuspiciousWhenSubmittedFasterThanDelay(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 60]]);

        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time());
        $request->getSession()->set('ui_honeypot_field', 'website');
        $this->setHoneypotValue($request, 'test_form', 'website', '');

        $botProtection = new FormBotProtection($configService);

        $this->assertTrue($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));
    }

    public function testIsSuspiciousFalseForLegitimateSubmission(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 3]]);

        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time() - 60);
        $request->getSession()->set('ui_honeypot_field', 'website');
        $this->setHoneypotValue($request, 'test_form', 'website', '');

        $botProtection = new FormBotProtection($configService);

        $this->assertFalse($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));
    }

    // "site-form-delay" isn't seeded when c975l/config-bundle hasn't loaded it yet - falls back to 7s
    // Nothing in the entry, no delay to enforce: the honeypot is left to answer on its own rather than a delay nobody set
    public function testIsSuspiciousEnforcesNoDelayWhenTheEntryIsEmpty(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', null]]);

        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time());
        $request->getSession()->set('ui_honeypot_field', 'website');
        $this->setHoneypotValue($request, 'test_form', 'website', '');

        $botProtection = new FormBotProtection($configService);

        $this->assertFalse($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));
    }

    // A form's own delay wins over the site-wide one, both ways: a single pasted url is sent well under 7s, and a form may ask for more too
    public function testAFormOwnDelayOverridesTheSiteWideOne(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 7]]);
        $botProtection = new FormBotProtection($configService);

        $fast = $this->requestWithSession();
        $fast->getSession()->set('test_started_at', time() - 2);
        $this->assertFalse($botProtection->isSuspicious($fast, 'test_form', 'test_started_at', 1));

        $slow = $this->requestWithSession();
        $slow->getSession()->set('test_started_at', time() - 10);
        $this->assertTrue($botProtection->isSuspicious($slow, 'test_form', 'test_started_at', 30));
    }

    // The timer is consumed, the honeypot is not: a form re-displayed after a validation error keeps its field, and is timed again from that display
    public function testIsSuspiciousConsumesTheTimerButKeepsTheHoneypot(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 3]]);

        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time() - 60);
        $request->getSession()->set('ui_honeypot_field', 'website');
        $request->getSession()->set('ui_honeypot_label', 'Website');
        $this->setHoneypotValue($request, 'test_form', 'website', '');

        $botProtection = new FormBotProtection($configService);
        $botProtection->isSuspicious($request, 'test_form', 'test_started_at');

        $this->assertFalse($request->getSession()->has('test_started_at'));
        $this->assertSame('website', $request->getSession()->get('ui_honeypot_field'));
        $this->assertSame('Website', $request->getSession()->get('ui_honeypot_label'));
    }

    // A POST with no session cookie that no display armed never went through the form: a bot posting straight at the url
    public function testIsSuspiciousWhenNoTimerWasArmedAndNoSessionWasOpen(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', null]]);
        $botProtection = new FormBotProtection($configService);
        $request = $this->requestWithSession();

        $this->assertTrue($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));
        $this->assertFalse($botProtection->isUntimed($request, 'test_started_at'), 'A POST with no session was shown back filled instead of dropped.');
    }

    // The same POST from a visitor holding a session (a second tab, a session expired) is not a bot: a caller not asking isUntimed() lets it through
    public function testIsNotSuspiciousWhenNoTimerWasArmedInAnOpenSession(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', null]]);
        $botProtection = new FormBotProtection($configService);

        $this->assertFalse($botProtection->isSuspicious($this->requestWithOpenSession(), 'test_form', 'test_started_at'));
    }

    // A POST no display armed in an open session is told apart before it is judged, so the caller can show it back instead of dropping it
    public function testIsUntimedUntilTheFormIsDisplayed(): void
    {
        $botProtection = new FormBotProtection($this->createStub(ConfigServiceInterface::class));
        $request = $this->requestWithOpenSession();

        $this->assertTrue($botProtection->isUntimed($request, 'test_started_at'));
        $botProtection->startTimer($request, 'test_started_at');
        $this->assertFalse($botProtection->isUntimed($request, 'test_started_at'));
    }

    // A form corrected after an error is timed from its re-display, so a human taking the usual time passes the second time too
    public function testACorrectedSubmissionIsAcceptedOnceTheFormIsDisplayedAgain(): void
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 3]]);
        $botProtection = new FormBotProtection($configService);
        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time() - 60);

        $this->assertFalse($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));

        $botProtection->startTimer($request, 'test_started_at');
        $request->getSession()->set('test_started_at', time() - 10);

        $this->assertFalse($botProtection->isSuspicious($request, 'test_form', 'test_started_at'));
    }

    // A legitimate submission in every other respect, carrying the given address
    private function submissionWithAddress(string $address): Request
    {
        $request = $this->requestWithSession();
        $request->getSession()->set('test_started_at', time() - 60);
        $request->getSession()->set('ui_honeypot_field', 'website');
        $request->request->set('test_form', ['website' => '', 'email' => $address, 'message' => 'Hello']);

        return $request;
    }

    private function protectionDenying(string $domain): FormBotProtection
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([['site-form-delay', 3]]);
        $senderDenylist = $this->createStub(SenderDenylist::class);
        $senderDenylist->method('isDenied')->willReturnCallback(static fn (string $denied): bool => $domain === $denied);

        return new FormBotProtection($configService, $senderDenylist);
    }

    // An address of a denied domain is dropped like a filled honeypot, the sender never told to try another
    public function testIsSuspiciousWhenAnAddressIsOfADeniedDomain(): void
    {
        $botProtection = $this->protectionDenying('lemail.my.id');

        $this->assertTrue($botProtection->isSuspicious($this->submissionWithAddress(' someone@lemail.my.id '), 'test_form', 'test_started_at'));
        $this->assertFalse($botProtection->isSuspicious($this->submissionWithAddress('someone@example.com'), 'test_form', 'test_started_at'));
    }

    // The password reset request asks for an existing account's address, which a domain denied since must not lock out
    public function testADeniedAddressPassesWhenTheSenderIsNotChecked(): void
    {
        $botProtection = $this->protectionDenying('lemail.my.id');

        $this->assertFalse($botProtection->isSuspicious($this->submissionWithAddress('someone@lemail.my.id'), 'test_form', 'test_started_at', checkSender: false));
    }
}
