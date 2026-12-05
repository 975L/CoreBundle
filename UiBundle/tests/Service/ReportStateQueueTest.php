<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Service\ReportService;
use c975L\UiBundle\Service\ReportStateQueue;
use PHPUnit\Framework\TestCase;

class ReportStateQueueTest extends TestCase
{
    // A thing stored by its id, as ReportStateField reads it
    private static function thing(?int $id): Form
    {
        $form = new Form();
        new \ReflectionProperty(Form::class, 'id')->setValue($form, $id);

        return $form;
    }

    // The last choice made for a thing is the one written, once it is stored, and only for that thing
    public function testTheLastChoiceIsWrittenForTheThingStored(): void
    {
        $thing = self::thing(12);
        $service = $this->createMock(ReportService::class);
        $service->expects($this->once())->method('setState')->with('page', '12', false, false);

        $queue = new ReportStateQueue($service);
        $queue->add($thing, 'page', 'id', true);
        $queue->add($thing, 'page', 'id', false);
        $queue->add(self::thing(13), 'page', 'id', true);
        $queue->flush($thing);
    }

    // Written once: a second save of the same thing finds nothing left to write
    public function testAFlushedChoiceIsForgotten(): void
    {
        $thing = self::thing(12);
        $service = $this->createMock(ReportService::class);
        $service->expects($this->once())->method('setState');

        $queue = new ReportStateQueue($service);
        $queue->add($thing, 'page', 'id', null);
        $queue->flush($thing);
        $queue->flush($thing);
    }

    // A thing with no key yet writes nothing, and a reset drops what was held
    public function testNothingIsWrittenWithoutAKeyNorAfterAReset(): void
    {
        $thing = self::thing(12);
        $service = $this->createMock(ReportService::class);
        $service->expects($this->never())->method('setState');

        $queue = new ReportStateQueue($service);
        $unsaved = self::thing(null);
        $queue->add($unsaved, 'page', 'id', true);
        $queue->flush($unsaved);
        $queue->add($thing, 'page', 'id', true);
        $queue->reset();
        $queue->flush($thing);
    }
}
