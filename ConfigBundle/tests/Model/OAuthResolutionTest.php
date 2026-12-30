<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Model;

use c975L\ConfigBundle\Model\OAuthResolution;
use PHPUnit\Framework\TestCase;

// Each refusal says its own reason, on the site and in its app alike
class OAuthResolutionTest extends TestCase
{
    public function testEachRefusalSaysItsReason(): void
    {
        $this->assertSame('flash.oauth_registration_closed', OAuthResolution::refused(OAuthResolution::REASON_REGISTRATION_CLOSED)->refusalMessage());
        $this->assertSame('flash.oauth_account_disabled', OAuthResolution::refused(OAuthResolution::REASON_ACCOUNT_DISABLED)->refusalMessage());
        $this->assertSame('flash.oauth_approval_pending', OAuthResolution::refused(OAuthResolution::REASON_APPROVAL_PENDING)->refusalMessage());
        $this->assertSame('flash.oauth_email_not_verified', OAuthResolution::refused(OAuthResolution::REASON_EMAIL_NOT_VERIFIED)->refusalMessage());
    }
}
