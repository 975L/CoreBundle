<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

// Writes a project from what is its own - its name, its place, its role, its steps - every label, description and narration key being derived from that name
abstract class AbstractGuidedProjectProvider implements GuidedProjectProviderInterface
{
    // The domain the keys are read in, the narrations being read in the same one suffixed with "_narration"
    protected const string TRANSLATION_DOMAIN = 'config';

    // "key" names a step after its project: "open" of "ui_media" reads "label.guided_step_ui_media_open". Whatever else the step sets is kept as is and wins over the derived keys, null dropping one: a step with nothing to describe says "'description' => null"
    /**
     * @param string|list<string>|null                       $role
     * @param list<array{key: string, ...<string, ?string>}> $steps
     *
     * @return array{slug: string, label: string, description: string, translation_domain: string, order: int, role: string|list<string>|null, steps: list<array<string, string>>}
     */
    protected static function project(string $name, int $order, string | array | null $role, array $steps): array
    {
        return [
            'slug' => str_replace('_', '-', $name),
            'label' => 'label.guided_project_' . $name,
            'description' => 'description.guided_project_' . $name,
            'translation_domain' => static::TRANSLATION_DOMAIN,
            'order' => $order,
            'role' => $role,
            'steps' => array_map(static function (array $step) use ($name): array {
                $key = $name . '_' . $step['key'];
                unset($step['key']);

                return array_filter([
                    'label' => 'label.guided_step_' . $key,
                    'description' => 'description.guided_step_' . $key,
                    'narration' => 'narration.guided_step_' . $key,
                    ...$step,
                ], static fn (?string $value): bool => null !== $value);
            }, $steps),
        ];
    }
}
