<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

use Rector\Config\RectorConfig;
use Rector\Php80\Rector\ClassMethod\AddParamBasedOnParentClassMethodRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;

// Same sets as the sites (SymfonyMigrate.sh), scaffold/ included as a file rewritten there would pass for customized; versions come from composer.json
return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/ConfigBundle/src',
        __DIR__ . '/ConfigBundle/tests',
        __DIR__ . '/ConfigBundle/scaffold',
        __DIR__ . '/UiBundle/src',
        __DIR__ . '/UiBundle/tests',
        __DIR__ . '/UiBundle/scaffold',
    ])
    ->withPhpSets()
    // Cache kept in the repository, so runs in other repositories neither compete with it nor empty it; bin/ci.sh leaves it out of its copy
    ->withCache(cacheDirectory: __DIR__ . '/.rector.cache')
    ->withComposerBased(symfony: true, doctrine: true)
    // Turns annotations into attributes, since without this set a leftover @Route or @Assert is a mere comment to Symfony 8
    ->withAttributesSets(symfony: true, doctrine: true, sensiolabs: true)
    // Two rector rules are skipped: readonly classes block site overrides, and copying parameters after variadic $args does not compile
    ->withSkip([
        AddParamBasedOnParentClassMethodRector::class,
        ReadOnlyClassRector::class,
        // MakerBundle templates open on <?= to print the generated file's own <?php tag, so Rector cannot parse them and they must stay that way
        __DIR__ . '/UiBundle/src/Resources/skeleton',
    ]);
