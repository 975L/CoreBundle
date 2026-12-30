<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Assets;

use c975L\UiBundle\Testing\JsCase;
use HeadlessChromium\Communication\Connection;
use HeadlessChromium\Communication\Message;
use HeadlessChromium\Communication\Session;
use PHPUnit\Framework\Attributes\Group;

// Tests the harness itself: one tab carries the run and losing it takes every remaining scenario, as when Chrome was upgraded mid-run
#[Group('browser')]
class JsCaseRecoveryTest extends JsCase
{
    // The tab is taken away exactly as the run found it gone: between two scenarios, so the next one meets a dead session on its very first message
    public function testAScenarioIsRunAgainOnATabOfItsOwnWhenTheRunsTabGoesAway(): void
    {
        $session = $this->tab()->getSession();
        $session->getConnection()->sendMessageSync(new Message('Target.closeTarget', ['targetId' => $session->getTargetId()]));

        $this->assertSame(
            'here',
            $this->observe('<p id="after">here</p>', [], 'return root.querySelector("#after").textContent;'),
            'A tab that went away under the run is never reopened, so every scenario after it reads the same dead session.'
        );
    }

    // Same loss seen the other way: Chrome answers -32001 while chrome-php believes the session alive, so an id Chrome never issued is used
    public function testAScenarioIsRunAgainWhenChromeNoLongerKnowsTheSession(): void
    {
        $session = $this->tab()->getSession();
        $connection = $session->getConnection();

        $sessions = new \ReflectionProperty(Connection::class, 'sessions');
        $sessions->setValue($connection, [...$sessions->getValue($connection), 'unknown-to-chrome' => $session]);
        new \ReflectionProperty(Session::class, 'sessionId')->setValue($session, 'unknown-to-chrome');

        $this->assertSame(
            'here',
            $this->observe('<p id="after">here</p>', [], 'return root.querySelector("#after").textContent;'),
            'A session Chrome no longer knows reaches the run as a failed evaluation rather than as a destroyed target, and is not replayed.'
        );
    }

    // A message Chrome leaves unanswered in time, as a loaded machine does, is replayed on a tab of its own rather than leaving its scenario to answer for the next one
    public function testAScenarioIsRunAgainWhenChromeAnswersTooLate(): void
    {
        new \ReflectionProperty(Connection::class, 'sendSyncDefaultTimeout')->setValue($this->tab()->getSession()->getConnection(), 0);

        $this->assertSame(
            'here',
            $this->observe('<p id="after">here</p>', [], 'return root.querySelector("#after").textContent;'),
            'A message left unanswered in time fails the scenario, and the scenario still running answers for the next one.'
        );
    }
}
