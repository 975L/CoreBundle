<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Templates;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Extension\CoreExtension;
use Twig\Loader\ArrayLoader;

// Search Console flags a VideoObject whose uploadDate is a bare day: the block stores one, the graph must state it as a date and time with its offset, on the same day
class VideoIframeUploadDateTest extends TestCase
{
    private const string FILTER = "uploadDate|date('c', false)";

    // A stored day becomes midnight with the offset, read in the server's timezone, the one Twig is set to never moving it to another day
    public function testTheDayBecomesADateTimeWithItsOffsetOnTheSameDay(): void
    {
        $default = date_default_timezone_get();

        try {
            foreach (['Europe/Paris' => '2024-05-03T00:00:00+02:00', 'America/Los_Angeles' => '2024-05-03T00:00:00-07:00'] as $timezone => $expected) {
                date_default_timezone_set($timezone);
                $twig = new Environment(new ArrayLoader(['t' => '{{ ' . self::FILTER . ' }}']));
                $twig->getExtension(CoreExtension::class)->setTimezone('UTC');

                $this->assertSame($expected, $twig->render('t', ['uploadDate' => '2024-05-03']));
            }
        } finally {
            date_default_timezone_set($default);
        }
    }

    // A full date and time already carrying its offset is kept as it is
    public function testADateTimeWithItsOffsetIsKept(): void
    {
        $twig = new Environment(new ArrayLoader(['t' => '{{ ' . self::FILTER . ' }}']));

        $this->assertSame('2024-05-03T10:15:00-07:00', $twig->render('t', ['uploadDate' => '2024-05-03T10:15:00-07:00']));
    }
}
