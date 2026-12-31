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
use c975L\UiBundle\Model\EmailAttachment;
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Registry\EmailLayoutRegistry;
use c975L\UiBundle\Service\EmailService;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Twig\Environment;

// Moved from ContactFormBundle alongside the class it tests, generalized from ContactForm/ContactFormEvent to the bundle-agnostic EmailSendRequest - see UPGRADE.md
class EmailServiceTest extends TestCase
{
    // Builds a MailerInterface double that records every message it is asked to send
    private function createRecordingMailer(): object
    {
        return new class implements MailerInterface {
            /** @var TemplatedEmail[] */
            public array $sent = [];

            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                $this->sent[] = $message;
            }
        };
    }

    // Builds an EmailService bound to the given mailer/config/security/twig behaviour
    private function createService(
        object $mailer,
        array $configValues = [],
        bool $isSuperAdmin = false,
        string $renderedHtml = '',
        ?EmailLayoutRegistry $emailLayoutRegistry = null,
        ?RequestStack $requestStack = null,
    ): EmailService {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('hasParameter')->willReturnCallback(
            static fn (string $parameter) => \array_key_exists($parameter, $configValues)
        );
        $configService->method('get')->willReturnCallback(
            static fn (string $parameter) => $configValues[$parameter] ?? null
        );
        $configService->method('getBool')->willReturnCallback(
            static fn ($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN)
        );

        $security = $this->createStub(Security::class);
        $security->method('isGranted')->willReturn($isSuperAdmin);

        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturn($renderedHtml);

        return new EmailService($configService, $mailer, $twig, $emailLayoutRegistry ?? new EmailLayoutRegistry(), $security, $requestStack ?? $this->createRequestStack());
    }

    // A request carrying a session, which is where debug mode leaves its previews - the whole condition, so a stack built without one is what "no session" looks like
    private function createRequestStack(bool $withSession = true): RequestStack
    {
        $request = new Request();
        if ($withSession) {
            $request->setSession(new Session(new MockArraySessionStorage()));
        }

        return new RequestStack([$request]);
    }

    public function testSendBuildsEmailFromRequestAndCallsMailerOnce(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $request = new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            replyTo: 'visitor@example.com',
        );

        $result = $service->send($request);

        $this->assertTrue($result);
        $this->assertCount(1, $mailer->sent);
        $sentEmail = $mailer->sent[0];
        $this->assertSame('Hello', $sentEmail->getSubject());
        $this->assertSame('from@example.com', $sentEmail->getFrom()[0]->getAddress());
        $this->assertSame('to@example.com', $sentEmail->getTo()[0]->getAddress());
        $this->assertSame('visitor@example.com', $sentEmail->getReplyTo()[0]->getAddress());
    }

    public function testSendFallsBackToConfigServiceWhenFromToNotGiven(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, [
            'email-from' => 'config-from@example.com',
            'email-to' => 'config-to@example.com',
        ]);

        $service->send(new EmailSendRequest(subject: 'Hello', context: [], template: 'emails/test.html.twig'));

        $sentEmail = $mailer->sent[0];
        $this->assertSame('config-from@example.com', $sentEmail->getFrom()[0]->getAddress());
        $this->assertSame('config-to@example.com', $sentEmail->getTo()[0]->getAddress());
    }

    // The site's name on a visitor's address made a reply read "Site contact <visitor@example.com>"
    public function testConfiguredNamesAreNotGivenToSomebodyElsesAddress(): void
    {
        $sentEmail = $this->sendWithConfiguredNames(from: 'shop@example.com', to: 'visitor@example.com', replyTo: 'visitor@example.com');

        $this->assertSame('Site', $sentEmail->getFrom()[0]->getName());
        $this->assertSame('visitor@example.com', $sentEmail->getTo()[0]->getName());
        $this->assertSame('visitor@example.com', $sentEmail->getReplyTo()[0]->getName());
    }

    // Left out or given as they are configured, the site's own addresses keep their names
    public function testConfiguredNamesAreKeptOnTheConfiguredAddresses(): void
    {
        foreach ([[], ['to' => 'to@example.com', 'replyTo' => 'reply@example.com']] as $addresses) {
            $sentEmail = $this->sendWithConfiguredNames(...$addresses);

            $this->assertSame('Site', $sentEmail->getFrom()[0]->getName());
            $this->assertSame('Site owner', $sentEmail->getTo()[0]->getName());
            $this->assertSame('Site contact', $sentEmail->getReplyTo()[0]->getName());
        }
    }

    // Sends one email from a site whose three addresses are named
    private function sendWithConfiguredNames(?string $from = null, ?string $to = null, ?string $replyTo = null): Email
    {
        $mailer = $this->createRecordingMailer();
        $this->createService($mailer, [
            'email-from' => 'from@example.com',
            'email-from-name' => 'Site',
            'email-to' => 'to@example.com',
            'email-to-name' => 'Site owner',
            'email-reply-to' => 'reply@example.com',
            'email-reply-to-name' => 'Site contact',
        ])->send(new EmailSendRequest(subject: 'Hello', context: [], template: 'emails/test.html.twig', from: $from, to: $to, replyTo: $replyTo));

        return $mailer->sent[0];
    }

    public function testSendSendsCopyToCopyToEmailAddress(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $request = new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            replyTo: 'siteowner@example.com',
            copyToEmail: 'visitor@example.com',
        );

        $service->send($request);

        $this->assertCount(2, $mailer->sent);
        $copy = $mailer->sent[1];
        $this->assertSame('visitor@example.com', $copy->getTo()[0]->getAddress());
        $this->assertFalse($copy->getHeaders()->has('Reply-To'));
    }

    public function testSendReturnsFalseAndRecordsErrorWhenMailerThrows(): void
    {
        $mailer = new class implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new TransportException('SMTP connection refused');
            }
        };
        $service = $this->createService($mailer);

        $request = new EmailSendRequest(subject: 'Hello', context: [], template: 'emails/test.html.twig', from: 'from@example.com', to: 'to@example.com');
        $result = $service->send($request);

        $this->assertFalse($result);
        $this->assertSame('SMTP connection refused', $service->getLastError());
    }

    // What the law calls a durable medium travels with the message: a link points at a page that can be rewritten, a file the customer keeps cannot
    public function testAnAttachmentTravelsWithTheMessage(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $service->send(new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            attachments: [new EmailAttachment('cgv.pdf', '%PDF-1.7 fake')],
        ));

        $this->assertCount(1, $mailer->sent);
        $attachments = $mailer->sent[0]->getAttachments();
        $this->assertCount(1, $attachments);
        $this->assertSame('cgv.pdf', $attachments[0]->getFilename());
        $this->assertSame('%PDF-1.7 fake', $attachments[0]->getBody());
        $this->assertStringStartsWith('application/pdf', (string) $attachments[0]->getPreparedHeaders()->get('Content-Type')?->getBodyAsString());
    }

    // The copy is the same message sent to a second address, so it carries the same files - a shop archiving its orders keeps the document it sent
    public function testTheCopySentElsewhereCarriesTheSameFiles(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $service->send(new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            copyToEmail: 'archive@example.com',
            attachments: [new EmailAttachment('cgv.pdf', '%PDF-1.7 fake')],
        ));

        $this->assertCount(2, $mailer->sent);
        $this->assertCount(1, $mailer->sent[1]->getAttachments());
    }

    // Named and never stashed: the preview is written into the session, and a document of a few hundred kilobytes there would travel with every request until a page reads it
    public function testTheDebugPreviewNamesTheAttachedFilesWithoutCarryingThem(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService(
            $mailer,
            ['email-debug' => 'true'],
            isSuperAdmin: true,
            renderedHtml: '<html><body><p>Rendered email</p></body></html>',
        );

        $service->send(new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            attachments: [new EmailAttachment('cgv.pdf', '%PDF-1.7 fake')],
        ));

        $previews = $service->consumeDebugPreviews();
        $this->assertCount(1, $previews);
        $this->assertStringContainsString('Attachments: cgv.pdf', $previews[0]);
        $this->assertStringNotContainsString('%PDF-1.7 fake', $previews[0]);
    }

    public function testSendStashesRenderedHtmlAsDebugPreviewAndDoesNotSendEmailWhenDebugModeEnabledForSuperAdmin(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService(
            $mailer,
            ['email-debug' => 'true'],
            isSuperAdmin: true,
            renderedHtml: '<html><body><p>Rendered email</p></body></html>',
        );

        $request = new EmailSendRequest(subject: 'Hello', context: [], template: 'emails/test.html.twig', from: 'from@example.com', to: 'to@example.com');

        // No output must be echoed mid-request, as that would break header/cookie sending on the redirect that follows
        ob_start();
        $result = $service->send($request);
        $output = ob_get_clean();
        $this->assertSame('', $output);

        $this->assertTrue($result);
        $this->assertCount(0, $mailer->sent);

        $previews = $service->consumeDebugPreviews();
        $this->assertCount(1, $previews);
        $this->assertStringContainsString('EMAIL DEBUG', $previews[0]);
        $this->assertStringContainsString('Hello', $previews[0]);
        $this->assertStringContainsString('<p>Rendered email</p>', $previews[0]);
        $this->assertStringContainsString('From: from@example.com', $previews[0]);
        $this->assertStringContainsString('To: to@example.com', $previews[0]);

        // consumeDebugPreviews() clears the stash, so a second call returns nothing
        $this->assertSame([], $service->consumeDebugPreviews());
    }

    public function testSendStashesOnePreviewPerEmailWhenCopyToEmailSetInDebugMode(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService(
            $mailer,
            ['email-debug' => 'true'],
            isSuperAdmin: true,
            renderedHtml: '<html><body><p>Rendered email</p></body></html>',
        );

        $request = new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            copyToEmail: 'sender@example.com',
        );

        $result = $service->send($request);
        $this->assertTrue($result);
        $this->assertCount(0, $mailer->sent);

        $previews = $service->consumeDebugPreviews();
        // Both the "to" recipient email and the sender's copy must be kept, not just the last one
        $this->assertCount(2, $previews);
        $this->assertStringContainsString('To: to@example.com', $previews[0]);
        $this->assertStringContainsString('To: sender@example.com', $previews[1]);

        $this->assertSame([], $service->consumeDebugPreviews());
    }

    public function testSendStillSendsEmailWhenDebugModeEnabledButUserIsNotSuperAdmin(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService(
            $mailer,
            ['email-debug' => 'true'],
            isSuperAdmin: false,
            renderedHtml: '<p>Rendered email</p>',
        );

        $request = new EmailSendRequest(subject: 'Hello', context: [], template: 'emails/test.html.twig', from: 'from@example.com', to: 'to@example.com');
        $result = $service->send($request);

        $this->assertTrue($result);
        $this->assertCount(1, $mailer->sent);
    }

    public function testSendReturnsFalseAndRecordsErrorWhenFromOrToIsMissing(): void
    {
        $service = $this->createService($this->createRecordingMailer());

        $result = $service->send(new EmailSendRequest(subject: 'Hello', context: [], template: 'emails/test.html.twig'));

        $this->assertFalse($result);
        $this->assertSame('Missing email parameter(s)', $service->getLastError());
    }

    // "html" (e.g. EmailTemplateRenderer output) is an alternative to "template" - see EmailSendRequest Ahead of the body the caller rendered, escaped, right after <body> on a whole document
    public function testAPrefaceGoesAheadOfAnHtmlBody(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, ['email-from' => 'from@example.com', 'email-to' => 'to@example.com']);

        $service->send(new EmailSendRequest(subject: 'S', context: [], html: '<html><body class="b"><p>Body</p></body></html>', preface: 'A <fixed> sentence'));

        $this->assertSame('<html><body class="b"><p><em>A &lt;fixed&gt; sentence</em></p><p>Body</p></body></html>', $mailer->sent[0]->getHtmlBody());
    }

    // A site's own template says nothing of a sentence it was never told about, so it is rendered here and the sentence put in front
    public function testAPrefaceGoesAheadOfASitesOwnTemplate(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, ['email-from' => 'from@example.com', 'email-to' => 'to@example.com'], renderedHtml: '<p>Own template</p>');

        $service->send(new EmailSendRequest(subject: 'S', context: [], template: 'own.html.twig', preface: 'Sentence'));

        $this->assertNull($mailer->sent[0]->getHtmlTemplate());
        $this->assertSame('<p><em>Sentence</em></p><p>Own template</p>', $mailer->sent[0]->getHtmlBody());
    }

    // Inside the site's layout, not above it
    public function testAPrefaceGoesInsideTheLayoutOfAWrappedBody(): void
    {
        $mailer = $this->createRecordingMailer();
        $layout = $this->createStub(EmailLayoutRegistry::class);
        $layout->method('wrap')->willReturnCallback(static fn (string $body): string => '<div class="layout">' . $body . '</div>');
        $service = $this->createService($mailer, ['email-from' => 'from@example.com', 'email-to' => 'to@example.com'], renderedHtml: '<p>Body</p>', emailLayoutRegistry: $layout);

        $service->send(new EmailSendRequest(subject: 'S', context: [], template: 'body.html.twig', wrapLayout: true, preface: 'Sentence'));

        $this->assertSame('<div class="layout"><p><em>Sentence</em></p><p>Body</p></div>', $mailer->sent[0]->getHtmlBody());
    }

    public function testSendUsesRawHtmlBodyWhenHtmlGivenInsteadOfTemplate(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $request = new EmailSendRequest(
            subject: 'Hello',
            context: [],
            html: '<p>Already rendered</p>',
            from: 'from@example.com',
            to: 'to@example.com',
        );

        $result = $service->send($request);

        $this->assertTrue($result);
        $this->assertSame('<p>Already rendered</p>', $mailer->sent[0]->getHtmlBody());
    }

    public function testSendReturnsFalseWhenNoBodyAtAllIsGiven(): void
    {
        $service = $this->createService($this->createRecordingMailer());

        $result = $service->send(new EmailSendRequest(subject: 'Hello', context: [], from: 'from@example.com', to: 'to@example.com'));

        $this->assertFalse($result);
        $this->assertSame('EmailSendRequest needs exactly one of "template", "html" or "text"', $service->getLastError());
    }

    // Two bodies used to go out as whichever buildEmails() tested first, the text one here, dropping the template without a word
    public function testSendReturnsFalseWhenMoreThanOneBodyIsGiven(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $request = new EmailSendRequest(
            subject: 'Hello',
            context: [],
            template: 'emails/test.html.twig',
            from: 'from@example.com',
            to: 'to@example.com',
            text: 'Plain body',
        );

        $result = $service->send($request);

        $this->assertFalse($result);
        $this->assertSame('EmailSendRequest needs exactly one of "template", "html" or "text"', $service->getLastError());
        $this->assertCount(0, $mailer->sent);
    }

    // A system email written by a command, on a site with no layout registered, goes out as plain text alone
    public function testSendDeliversAPlainTextBodyAsIs(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $result = $service->send(new EmailSendRequest(
            subject: 'Backup Report',
            context: [],
            from: 'from@example.com',
            to: 'to@example.com',
            text: "28 run(s): 28 ok\nLast run on 29/07/2026",
        ));

        $this->assertTrue($result);
        $this->assertSame("28 run(s): 28 ok\nLast run on 29/07/2026", $mailer->sent[0]->getTextBody());
        $this->assertNull($mailer->sent[0]->getHtmlBody());
    }

    // Nothing to re-render and no markup either, so the preview shows the text as it will be received rather than an empty page
    public function testSendStashesAPlainTextBodyAsDebugPreview(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, ['email-debug' => 'true'], isSuperAdmin: true);

        $service->send(new EmailSendRequest(
            subject: 'Backup Report',
            context: [],
            from: 'from@example.com',
            to: 'to@example.com',
            text: 'Everything <ok>',
        ));

        $previews = $service->consumeDebugPreviews();

        $this->assertSame([], $mailer->sent);
        $this->assertStringContainsString('<pre style="white-space:pre-wrap;">Everything &lt;ok&gt;</pre>', $previews[0]);
    }

    // With no template there is nothing to re-render, so the debug preview uses the html body directly
    public function testSendStashesRawHtmlAsDebugPreviewWhenHtmlGivenInDebugMode(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, ['email-debug' => 'true'], isSuperAdmin: true);

        $request = new EmailSendRequest(
            subject: 'Hello',
            context: [],
            html: '<p>Already rendered</p>',
            from: 'from@example.com',
            to: 'to@example.com',
        );

        $result = $service->send($request);

        $this->assertTrue($result);
        $this->assertCount(0, $mailer->sent);
        $this->assertStringContainsString('<p>Already rendered</p>', $service->consumeDebugPreviews()[0]);
    }

    // Debug mode holds an email back only when there is a session to leave its preview in - a console command or a webhook sends for real rather than destroying the message silently
    public function testSendStillSendsEmailInDebugModeWhenThereIsNoSessionToStashThePreviewIn(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService(
            $mailer,
            ['email-debug' => 'true'],
            isSuperAdmin: true,
            requestStack: $this->createRequestStack(withSession: false),
        );

        $result = $service->send(new EmailSendRequest(
            subject: 'Hello',
            context: [],
            html: '<p>body</p>',
            from: 'from@example.com',
            to: 'to@example.com',
        ));

        $this->assertTrue($result);
        $this->assertCount(1, $mailer->sent);
        $this->assertSame([], $service->consumeDebugPreviews());
    }

    // A bundle shipping the body of its email alone: the layout comes from whichever EmailLayoutProviderInterface is registered, so the branding stays in one place instead of one {% extends %} per bundle
    public function testWrapLayoutRendersTheTemplateAndWrapsItThroughTheRegistry(): void
    {
        $registry = new EmailLayoutRegistry();
        $registry->addProvider(new class implements \c975L\UiBundle\Contract\EmailLayoutProviderInterface {
            public function wrap(string $bodyHtml, ?string $locale = null): string
            {
                return '<div id="branded">' . $bodyHtml . '</div>';
            }
        });

        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, renderedHtml: '<p>body</p>', emailLayoutRegistry: $registry);

        $service->send(new EmailSendRequest(
            subject: 'Order',
            context: [],
            template: '@c975LPayment/emails/confirm_order.html.twig',
            from: 'shop@example.test',
            to: 'buyer@example.test',
            wrapLayout: true,
        ));

        $this->assertSame('<div id="branded"><p>body</p></div>', $mailer->sent[0]->getHtmlBody());
        $this->assertNull($mailer->sent[0]->getHtmlTemplate());
    }

    // A system email keeps its plain text and gains its HTML twin in the site's layout, so every email the site sends carries its branding
    public function testAPlainTextBodyGetsItsHtmlTwinInTheLayout(): void
    {
        $registry = new EmailLayoutRegistry();
        $registry->addProvider(new class implements \c975L\UiBundle\Contract\EmailLayoutProviderInterface {
            public function wrap(string $bodyHtml, ?string $locale = null): string
            {
                return '<div id="branded">' . $bodyHtml . '</div>';
            }
        });

        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, renderedHtml: '<p>28 run(s)</p>', emailLayoutRegistry: $registry);

        $service->send(new EmailSendRequest(subject: 'Backup Report', context: [], from: 'from@example.com', to: 'to@example.com', text: '28 run(s)'));

        $this->assertSame('28 run(s)', $mailer->sent[0]->getTextBody());
        $this->assertSame('<div id="branded"><p>28 run(s)</p></div>', $mailer->sent[0]->getHtmlBody());
    }

    // No provider registered: the body goes out as it is rather than not at all
    public function testWrapLayoutFallsBackOnTheBodyWhenNoLayoutIsRegistered(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer, renderedHtml: '<p>body</p>');

        $service->send(new EmailSendRequest(
            subject: 'Order',
            context: [],
            template: '@c975LPayment/emails/confirm_order.html.twig',
            from: 'shop@example.test',
            to: 'buyer@example.test',
            wrapLayout: true,
        ));

        $this->assertSame('<p>body</p>', $mailer->sent[0]->getHtmlBody());
    }

    // A blind copy, invisible to the recipient - what a shop keeping a record of every order email needs, and what copyToEmail (a second, separate message) is not
    public function testBccIsAddedToTheEmail(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $service->send(new EmailSendRequest(
            subject: 'Order',
            context: [],
            html: '<p>body</p>',
            from: 'shop@example.test',
            to: 'buyer@example.test',
            bcc: 'archive@example.test',
        ));

        $this->assertSame('archive@example.test', $mailer->sent[0]->getBcc()[0]->getAddress());
    }

    // The copy is a clone of the main email, so it would carry its Bcc along and the archive would receive the message twice
    public function testBccIsNotCarriedOverToTheCopy(): void
    {
        $mailer = $this->createRecordingMailer();
        $service = $this->createService($mailer);

        $service->send(new EmailSendRequest(
            subject: 'Order',
            context: [],
            html: '<p>body</p>',
            from: 'shop@example.test',
            to: 'buyer@example.test',
            copyToEmail: 'buyer-copy@example.test',
            bcc: 'archive@example.test',
        ));

        $this->assertCount(2, $mailer->sent);
        $this->assertSame('archive@example.test', $mailer->sent[0]->getBcc()[0]->getAddress());
        $this->assertSame([], $mailer->sent[1]->getBcc());
    }

    // A reminder's one-click unsubscribe (RFC 8058) rides on the message, the copy sent elsewhere being another recipient's
    public function testTheRequestsHeadersAreSetOnTheMessageAndNotOnTheCopy(): void
    {
        $mailer = $this->createRecordingMailer();
        $this->createService($mailer)->send(new EmailSendRequest(
            subject: 'Reminder',
            context: [],
            html: '<p>body</p>',
            from: 'shop@example.test',
            to: 'buyer@example.test',
            copyToEmail: 'buyer-copy@example.test',
            headers: ['List-Unsubscribe' => '<https://example.test/unsubscribe/abc>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'],
        ));

        $headers = $mailer->sent[0]->getHeaders();
        $this->assertSame('<https://example.test/unsubscribe/abc>', $headers->get('List-Unsubscribe')->getBodyAsString());
        $this->assertSame('List-Unsubscribe=One-Click', $headers->get('List-Unsubscribe-Post')->getBodyAsString());
        $this->assertFalse($mailer->sent[1]->getHeaders()->has('List-Unsubscribe'));
    }

    // A name that is no plain header name, one the message builds itself, or a value broken over lines (a header injection) is dropped
    public function testAHeaderThatCouldRewriteTheMessageIsDropped(): void
    {
        $mailer = $this->createRecordingMailer();
        $this->createService($mailer)->send(new EmailSendRequest(
            subject: 'Reminder',
            context: [],
            html: '<p>body</p>',
            from: 'shop@example.test',
            to: 'buyer@example.test',
            headers: ['Bcc' => 'spy@example.test', 'X-Bad: y' => 'z', 'X-Injected' => "a\r\nBcc: spy@example.test", 'X-Kept' => 'ok'],
        ));

        $headers = $mailer->sent[0]->getHeaders();
        $this->assertSame([], $mailer->sent[0]->getBcc());
        $this->assertFalse($headers->has('X-Injected'));
        $this->assertSame('ok', $headers->get('X-Kept')->getBodyAsString());
    }
}
