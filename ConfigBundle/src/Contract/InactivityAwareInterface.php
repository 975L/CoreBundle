<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Contract;

// Inactivity tracking for users-cleanup, optional so sites without it keep working until re-scaffolding
interface InactivityAwareInterface extends UserInterface
{
    // The domain of the address an anonymized account is given, reserved by RFC 2606 so no email can ever reach it - also how the command tells those accounts apart without a column of their own
    public const string ANONYMIZED_DOMAIN = 'anonymized.invalid';

    public function getEmail(): ?string;

    // A disabled account (banned, or never confirmed) is anonymized without being warned, since it cannot log in
    public function isEnabled(): bool;

    // Last successful login, set to the creation date for an account that never logged in, so the clock always has a start
    public function getLastLogin(): ?\DateTimeInterface;

    public function setLastLogin(\DateTimeInterface $lastLogin): static;

    // When the "your account will be anonymized" email was sent, null once the user logs in again
    public function getInactivityNoticeSentAt(): ?\DateTimeInterface;

    public function setInactivityNoticeSentAt(?\DateTimeInterface $inactivityNoticeSentAt): static;

    // Replaces personal data with neutral values, keeping the row for accounting, the app knowing its own fields
    public function anonymize(): void;
}
