<?php

namespace App\Tests\Security;

use App\Entity\User;
use App\Security\UserChecker;
use c975L\ConfigBundle\Service\AccountApprover;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserInterface;

class UserCheckerTest extends TestCase
{
    public function testCheckPreAuthThrowsWhenUserIsNotEnabled(): void
    {
        $user = new User()->setIsEnabled(false);

        $this->expectException(DisabledException::class);
        new UserChecker($this->createStub(AccountApprover::class))->checkPreAuth($user);
    }

    public function testCheckPreAuthDoesNotThrowWhenUserIsEnabled(): void
    {
        $user = new User()->setIsEnabled(true);

        new UserChecker($this->createStub(AccountApprover::class))->checkPreAuth($user);

        $this->addToAssertionCount(1);
    }

    public function testCheckPreAuthIgnoresUsersNotInstanceOfAppUser(): void
    {
        $user = $this->createStub(UserInterface::class);

        new UserChecker($this->createStub(AccountApprover::class))->checkPreAuth($user);

        $this->addToAssertionCount(1);
    }

    // A confirmed address waiting for an administrator is told so, rather than refused as disabled
    public function testAnAccountWaitingForApprovalIsToldSo(): void
    {
        $user = new User()->setIsVerified(true)->setIsEnabled(false);
        $accountApprover = $this->createStub(AccountApprover::class);
        $accountApprover->method('isPending')->willReturn(true);

        $this->expectException(CustomUserMessageAccountStatusException::class);
        new UserChecker($accountApprover)->checkPreAuth($user);
    }

    public function testCheckPostAuthDoesNothing(): void
    {
        $user = new User()->setIsEnabled(false);

        new UserChecker($this->createStub(AccountApprover::class))->checkPostAuth($user);

        $this->addToAssertionCount(1);
    }
}
