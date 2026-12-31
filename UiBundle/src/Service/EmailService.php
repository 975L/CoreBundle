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
use c975L\UiBundle\Model\EmailSendRequest;
use c975L\UiBundle\Registry\EmailLayoutRegistry;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

// Sends an EmailSendRequest for any bundle, with config fallbacks, receive-copy and a ROLE_SUPER_ADMIN debug preview
class EmailService
{
    // Where the previews wait for the page that shows them - a session attribute and not a flash, the layout rendering every flash it finds as an alert and an email being a whole html document
    public const string DEBUG_PREVIEWS_KEY = 'ui_email_debug_previews';

    // What the message builds itself, or what Mime computes, left out of a request's own headers
    private const array RESERVED_HEADERS = ['from', 'to', 'cc', 'bcc', 'reply-to', 'sender', 'subject', 'date', 'message-id', 'return-path', 'mime-version', 'content-type', 'content-transfer-encoding', 'content-disposition'];

    private ?string $lastError = null;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly MailerInterface $mailer,
        private readonly \Twig\Environment $twig,
        private readonly EmailLayoutRegistry $emailLayoutRegistry,
        private readonly Security $security,
        private readonly RequestStack $requestStack,
    ) {
    }

    // Email and name from the request, else the configs, whose name only fits the site's own address: a visitor's is named by itself
    private function resolveAddress(?string $email, ?string $name, string $configKey): ?Address
    {
        $configured = $this->configFallback($configKey);
        $email ??= $configured;
        if (null === $email) {
            return null;
        }

        // The sender is always the site, whichever of its addresses it writes from
        $isOwnAddress = 'email-from' === $configKey || $email === $configured;
        $name ??= ($isOwnAddress ? $this->configFallback($configKey . '-name') : null) ?? $email;

        return new Address($email, $name);
    }

    private function configFallback(string $parameter): ?string
    {
        return $this->configService->hasParameter($parameter)
            ? ($this->configService->get($parameter) ?: null)
            : null;
    }

    // The one body the request carries, whichever of the three it names: one carrying two would silently go out as whichever a chain tests first, so it fails as plainly as one carrying none
    private function applyBody(TemplatedEmail $email, EmailSendRequest $request): void
    {
        if (1 !== count(array_filter([$request->template, $request->html, $request->text], static fn (?string $body): bool => null !== $body))) {
            throw new \Exception('EmailSendRequest needs exactly one of "template", "html" or "text"');
        }

        if (null !== $request->html) {
            $email->html($this->withPreface($request->html, $request->preface));

            return;
        }

        if (null !== $request->text) {
            // Plain text plus an HTML twin in the site layout when registered, so system emails carry branding too
            $email->text($request->text);
            $html = $this->emailLayoutRegistry->wrap($this->twig->render('@c975LUi/emails/text.html.twig', ['text' => $request->text]));
            if (null !== $html) {
                $email->html($html);
            }

            return;
        }

        if (!$request->wrapLayout && null === $request->preface) {
            $email->htmlTemplate($request->template);

            return;
        }

        // A site's own template being a whole document, nothing goes round it: the sentence goes in once it is rendered
        if (!$request->wrapLayout) {
            $email->html($this->withPreface($this->twig->render($request->template, $request->context), $request->preface));

            return;
        }

        // Rendered here so the registry's layout can wrap the bundle's email body
        $body = $this->withPreface($this->twig->render($request->template, $request->context), $request->preface);
        $email->html($this->emailLayoutRegistry->wrap($body) ?? $body);
    }

    // The request's sentence, escaped, at the top of the body
    private function withPreface(string $html, ?string $preface): string
    {
        return null === $preface ? $html : $this->atBodyStart(sprintf('<p><em>%s</em></p>', htmlspecialchars($preface)), $html);
    }

    // Right after <body> on a whole document, a single valid HTML document being kept, ahead of everything on a fragment. _callback, not preg_replace: a "$1" in $inserted would be read as a backreference
    private function atBodyStart(string $inserted, string $html): string
    {
        if (1 === preg_match('/<body[^>]*>/i', $html)) {
            return preg_replace_callback('/<body[^>]*>/i', static fn (array $matches): string => $matches[0] . $inserted, $html, 1);
        }

        return $inserted . $html;
    }

    // Builds the email and optional copy, without Reply-To and Bcc to hide the recipient and archive once
    private function buildEmails(EmailSendRequest $request): array
    {
        $from = $this->resolveAddress($request->from, $request->fromName, 'email-from');
        $to = $this->resolveAddress($request->to, $request->toName, 'email-to');

        if (null === $from || null === $to) {
            throw new \Exception('Missing email parameter(s)');
        }

        $email = new TemplatedEmail();
        $email->subject($request->subject);
        $email->from($from);
        $email->to($to);

        $replyTo = $this->resolveAddress($request->replyTo, $request->replyToName, 'email-reply-to');
        if (null !== $replyTo) {
            $email->replyTo($replyTo);
        }

        $this->applyBody($email, $request);
        $email->context($request->context);

        // Attached after the body, and to the message rather than to the request: a copy sent elsewhere is a clone of this one, so it carries the same files - it is the same message, sent to a second address
        foreach ($request->attachments as $attachment) {
            $email->attach($attachment->content, $attachment->filename, $attachment->contentType);
        }

        if (null !== $request->bcc) {
            $email->bcc(new Address($request->bcc));
        }

        $emails = [$email];

        if (null !== $request->copyToEmail) {
            $copy = clone $email;
            $copy->to(new Address($request->copyToEmail));
            $copy->getHeaders()->remove('Reply-To');
            // The blind copy archives the message that was actually sent, not each of its copies - the clone would otherwise carry it too, and the archive would get two of everything
            $copy->getHeaders()->remove('Bcc');
            $emails[] = $copy;
        }

        // Set after the copy is cloned: an unsubscribe link belongs to the recipient it was written for
        $this->applyHeaders($email, $request->headers);

        return $emails;
    }

    // The caller's own headers, those EmailService builds or Mime computes refused, and a value broken over lines (a header injection) dropped
    private function applyHeaders(TemplatedEmail $email, array $headers): void
    {
        foreach ($headers as $name => $value) {
            if (self::isAllowedHeader($name, $value)) {
                $email->getHeaders()->addTextHeader($name, $value);
            }
        }
    }

    // A plain header name the caller may set, with a value on a single line
    private static function isAllowedHeader(mixed $name, mixed $value): bool
    {
        if (!\is_string($name) || !\is_string($value) || 1 !== preg_match('/^[A-Za-z0-9-]{1,76}$/', $name)) {
            return false;
        }

        return !\in_array(strtolower($name), self::RESERVED_HEADERS, true) && 1 !== preg_match('/[\r\n\0]/', $value);
    }

    // Sends, or stashes a preview for ROLE_SUPER_ADMIN with "email-debug"; false and error message on failure
    public function send(EmailSendRequest $request): bool
    {
        $this->lastError = null;
        $debug = $this->isDebugPreviewing();

        try {
            foreach ($this->buildEmails($request) as $email) {
                if ($debug) {
                    // "html" has no template to re-render, and "text" is previewed monospaced as received
                    $renderedEmail = match (true) {
                        null !== $email->getHtmlTemplate() => $this->twig->render($email->getHtmlTemplate(), $email->getContext()),
                        null !== $email->getHtmlBody() => (string) $email->getHtmlBody(),
                        default => sprintf('<pre style="white-space:pre-wrap;">%s</pre>', htmlspecialchars((string) $email->getTextBody())),
                    };
                    $this->stashDebugPreview($this->wrapDebugEmail($email, $renderedEmail));
                    continue;
                }
                $this->mailer->send($email);
            }

            return true;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();

            return false;
        }
    }

    // Set only after a send() that returned false - the exception message, for the caller to surface however it likes (flash message, log...)
    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    // Preview goes to the session read by Email:DebugPreview; without a session the email is really sent
    private function isDebugPreviewing(): bool
    {
        return null !== $this->session()
            && $this->security->isGranted('ROLE_SUPER_ADMIN')
            && $this->configService->getBool($this->configService->get('email-debug'));
    }

    // Appended rather than written over: one submission can send an email and its copy, and a redirect can follow another send
    private function stashDebugPreview(string $preview): void
    {
        $session = $this->session();
        if (null === $session) {
            return;
        }

        $previews = $session->get(self::DEBUG_PREVIEWS_KEY, []);
        $previews[] = $preview;
        $session->set(self::DEBUG_PREVIEWS_KEY, $previews);
    }

    // Returns and clears the stashed debug previews, one per email that was rendered instead of sent.
    /** @return string[] */
    public function consumeDebugPreviews(): array
    {
        $session = $this->session();
        if (null === $session) {
            return [];
        }

        $previews = $session->get(self::DEBUG_PREVIEWS_KEY, []);
        $session->remove(self::DEBUG_PREVIEWS_KEY);

        return $previews;
    }

    // getSession() raises on a request that has none - a console command, a webhook - so the request is asked first
    private function session(): ?SessionInterface
    {
        $request = $this->requestStack->getCurrentRequest();

        return null !== $request && $request->hasSession() ? $request->getSession() : null;
    }

    // Attachment names only, as storing bytes in the session would weigh on every following request
    private function formatDebugAttachments(TemplatedEmail $email): string
    {
        $names = array_map(static fn ($attachment): string => (string) $attachment->getFilename(), $email->getAttachments());

        return [] === $names ? '' : '<br>' . htmlspecialchars(sprintf('Attachments: %s', implode(', ', $names)));
    }

    // Inserts a debug banner with the subject, the addresses and the attached files at the top of the email
    private function wrapDebugEmail(TemplatedEmail $email, string $renderedEmail): string
    {
        $banner = sprintf(
            '<div style="margin:0;padding:8px 16px;background:#e53e3e;color:#fff;font-family:sans-serif;font-weight:bold;">EMAIL DEBUG (not sent) — %s<br>%s%s</div>',
            htmlspecialchars($email->getSubject() ?? ''),
            $this->formatDebugAddresses($email),
            $this->formatDebugAttachments($email)
        );

        return $this->atBodyStart($banner, $renderedEmail);
    }

    // Formats From/To/Cc/Bcc addresses for the debug banner
    private function formatDebugAddresses(TemplatedEmail $email): string
    {
        $lines = [];
        foreach (['From' => $email->getFrom(), 'To' => $email->getTo(), 'Cc' => $email->getCc(), 'Bcc' => $email->getBcc()] as $label => $addresses) {
            if ([] === $addresses) {
                continue;
            }

            $lines[] = htmlspecialchars(sprintf('%s: %s', $label, implode(', ', array_map(
                static fn (Address $address) => '' !== $address->getName()
                    ? sprintf('%s <%s>', $address->getName(), $address->getAddress())
                    : $address->getAddress(),
                $addresses
            ))));
        }

        return implode('<br>', $lines);
    }
}
