<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Management;

use c975L\ConfigBundle\Management\AbstractGuidedProjectProvider;
use PHPUnit\Framework\TestCase;

class AbstractGuidedProjectProviderTest extends TestCase
{
    public function testEveryKeyIsDerivedFromTheNameOfTheProject(): void
    {
        $project = $this->project([['key' => 'open', 'url' => '/management']]);

        $this->assertSame([
            'slug' => 'catalog-item',
            'label' => 'label.guided_project_catalog_item',
            'description' => 'description.guided_project_catalog_item',
            'translation_domain' => 'catalog',
            'order' => 20010,
            'role' => 'ROLE_EDITOR',
            'steps' => [[
                'label' => 'label.guided_step_catalog_item_open',
                'description' => 'description.guided_step_catalog_item_open',
                'narration' => 'narration.guided_step_catalog_item_open',
                'url' => '/management',
            ]],
        ], $project);
    }

    // A step with nothing to describe drops the key rather than point at a translation nobody wrote, and one named otherwise keeps its own
    public function testWhatAStepSetsWinsOverTheDerivedKeys(): void
    {
        $steps = $this->project([
            ['key' => 'save', 'description' => null],
            ['key' => 'done', 'label' => 'label.guided_step_catalog_done'],
        ])['steps'];

        $this->assertArrayNotHasKey('description', $steps[0]);
        $this->assertSame('label.guided_step_catalog_done', $steps[1]['label']);
        $this->assertSame('narration.guided_step_catalog_item_done', $steps[1]['narration']);
    }

    /**
     * @param list<array<string, ?string>> $steps
     *
     * @return array<string, mixed>
     */
    private function project(array $steps): array
    {
        return new class ($steps) extends AbstractGuidedProjectProvider {
            protected const string TRANSLATION_DOMAIN = 'catalog';

            // Holds the steps under test
            public function __construct(private readonly array $steps)
            {
            }

            // One project, made of the steps under test
            public function getGuidedProjects(): array
            {
                return [self::project('catalog_item', 20010, 'ROLE_EDITOR', $this->steps)];
            }
        }->getGuidedProjects()[0];
    }
}
