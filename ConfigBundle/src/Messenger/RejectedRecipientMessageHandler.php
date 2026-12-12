<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Messenger;

use c975L\ConfigBundle\Service\MessengerFailedMessageService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Symfony\Component\Mailer\Messenger\MessageHandler;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

// Decorates Symfony's mailer handler so a recipient or a Reply-To (the visitor's address on a form) refused for good by the SMTP server for its reputation (5.7.1 naming an address on a RBL) is dropped with a warning, instead of being retried then logged as CRITICAL
class RejectedRecipientMessageHandler
{
    // SMTP enhanced status code of a delivery refused on a policy ground
    private const string POLICY_REJECTION = '5.7.1';

    public function __construct(
        private readonly MessageHandler $handler,
        private readonly LoggerInterface $logger,
    ) {
    }

    // Sends the email through the decorated handler, swallowing a reputation rejection of one of its recipients
    public function __invoke(SendEmailMessage $message): ?SentMessage
    {
        try {
            return ($this->handler)($message);
        } catch (UnexpectedResponseException $exception) {
            $recipient = $this->rejectedRecipient($message, $exception);
            if (null === $recipient) {
                throw $exception;
            }

            $this->logger->warning('Email dropped, its recipient or Reply-To being refused by the SMTP server: {error}', [
                'recipient' => $recipient,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    // Returns the recipient or Reply-To address a permanent 5.7.1 rejection for its reputation names, null for any other failure (relay denied, sender, authentication, server down...)
    private function rejectedRecipient(SendEmailMessage $message, UnexpectedResponseException $exception): ?string
    {
        $error = $exception->getMessage();
        if (5 !== intdiv($exception->getCode(), 100) || !str_contains($error, self::POLICY_REJECTION) || !MessengerFailedMessageService::isMinor($error)) {
            return null;
        }

        foreach ($this->addresses($message) as $address) {
            if (false !== stripos($error, $address->getAddress())) {
                return $address->getAddress();
            }
        }

        return null;
    }

    // Returns the envelope recipients, then the Reply-To addresses a form fills with what the visitor typed, the site's own sender left out so a visitor typing it cannot hide the sender's rejection
    /** @return Address[] */
    private function addresses(SendEmailMessage $message): array
    {
        $email = $message->getMessage();
        $envelope = $message->getEnvelope() ?? Envelope::create($email);
        $sender = $envelope->getSender()->getAddress();
        $replyTo = $email instanceof Email ? array_filter($email->getReplyTo(), fn (Address $address) => 0 !== strcasecmp($address->getAddress(), $sender)) : [];

        return [...$envelope->getRecipients(), ...$replyTo];
    }
}
