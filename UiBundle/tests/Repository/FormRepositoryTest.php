<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Repository;

use c975L\UiBundle\Entity\Form;
use c975L\UiBundle\Repository\FormRepository;
use PHPUnit\Framework\TestCase;

class FormRepositoryTest extends TestCase
{
    private function repository(?Form $found): FormRepository
    {
        $repository = $this->getMockBuilder(FormRepository::class)->disableOriginalConstructor()->onlyMethods(['findOneBy'])->getMock();
        $repository->expects($this->once())->method('findOneBy')->with(['name' => 'catalog'])->willReturn($found);

        return $repository;
    }

    // A form switched off, or missing, is none
    public function testOnlyAnEnabledFormIsFound(): void
    {
        $this->assertNotNull($this->repository(new Form()->setEnabled(true))->findEnabledByName('catalog'));
        $this->assertNull($this->repository(new Form()->setEnabled(false))->findEnabledByName('catalog'));
        $this->assertNull($this->repository(null)->findEnabledByName('catalog'));
    }
}
