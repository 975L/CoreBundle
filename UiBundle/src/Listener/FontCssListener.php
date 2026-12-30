<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Listener;

use c975L\UiBundle\CacheWarmer\StylesheetCacheWarmer;
use c975L\UiBundle\Entity\Font;
use c975L\UiBundle\Repository\FontRepository;
use c975L\UiBundle\Service\BuildFileWriter;
use c975L\UiBundle\Twig\FontPreloadExtension;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Contracts\Cache\CacheInterface;

// Regenerates the compiled @font-face stylesheet from every uploaded Font, on flush and on cache warmup
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
class FontCssListener implements CacheWarmerInterface
{
    // Entity events only set a flag, so the file is rewritten once per flush, not once per imported font
    private bool $stale = false;

    public function __construct(
        private readonly FontRepository $fontRepository,
        private readonly StylesheetCacheWarmer $stylesheetCacheWarmer,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        #[Autowire(param: 'c975l_ui.build_dir')]
        private readonly string $buildDir,
        private readonly CacheInterface $cache,
    ) {
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->markIfFont($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->markIfFont($args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->markIfFont($args->getObject());
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if (!$this->stale) {
            return;
        }

        $this->stale = false;
        $this->regenerate();
    }

    public function isOptional(): bool
    {
        return true;
    }

    // Guards the warmup query only, as "site_font" may not exist on first install or deploy before migrations
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        try {
            $this->regenerate();
        } catch (DBALException) {
            return [];
        }

        return [];
    }

    private function markIfFont(object $entity): void
    {
        if ($entity instanceof Font) {
            $this->stale = true;
        }
    }

    // Rewrites the whole file from every current Font row, not just the one that changed
    private function regenerate(): void
    {
        // The <head>'s preloads are computed from the same rows, so they go stale at the same moment
        $this->cache->delete(FontPreloadExtension::CACHE_KEY);

        $blocks = [];
        foreach ($this->fontRepository->findAllOrdered() as $font) {
            $rule = $this->fontFaceRule($font);
            if (null !== $rule) {
                $blocks[] = $rule;
            }
        }

        BuildFileWriter::write($this->projectDir, $this->buildDir, 'site-fonts-uploaded.css', implode("\n", $blocks));

        // Rebuilds the concatenated site.css prod actually links, else a new font waits for the next warmup
        $this->stylesheetCacheWarmer->compileAll();
    }

    // One Font row as its @font-face rule, or null for a row with nothing to serve yet (no uploaded file, unknown format)
    private function fontFaceRule(Font $font): ?string
    {
        $format = $font->getFormat();
        if (null === $font->getFilename() || null === $format) {
            return null;
        }

        return sprintf(
            "@font-face {\n    font-family: \"%s\";\n    src: url(\"/%s\") format(\"%s\");\n    font-weight: %s;\n    font-style: %s;\n    font-display: swap;\n}\n",
            str_replace('"', '\\"', $font->getName() ?? ''),
            $font->getFilename(),
            $format,
            // The full 100-900 span is always safe, the browser clamping to what the file supports
            $font->isVariable() ? '100 900' : (string) $font->getWeight(),
            $font->getStyle(),
        );
    }
}
