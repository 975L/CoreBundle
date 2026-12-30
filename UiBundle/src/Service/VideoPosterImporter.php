<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\UiBundle\Entity\Block;
use c975L\UiBundle\Entity\Media;
use c975L\UiBundle\Video\VideoPlatform;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// Imports a platform still once when "importPoster" is ticked, avoiding third-party requests and consent
class VideoPosterImporter
{
    // A still is a few hundred KB; anything past this is not one, and is dropped rather than written to disk
    private const int MAX_BYTES = 4_000_000;

    private const int TIMEOUT = 8;

    // The files written by toTemporaryFile() during this request, kept to be swept once it is over
    private array $temporaryPaths = [];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?MediaTranslator $mediaTranslator = null,
    ) {
    }

    // Sweeps stills downloaded by rejected submissions, which Vich never moves
    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function removeTemporaryFiles(): void
    {
        foreach ($this->temporaryPaths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->temporaryPaths = [];
    }

    // Imports the poster for a ticked "video_iframe", doing nothing for other kinds or unsupported urls
    public function importIfRequested(Block $block): void
    {
        $data = $block->getData();
        if ('video_iframe' !== $block->getKind() || empty($data['importPoster'])) {
            return;
        }

        // Cleared whatever happens next: a failed import must not leave the box ticked, or every later save would retry a download that already did not answer
        unset($data['importPoster']);
        $block->setData($data);

        $file = $this->fetch($data['src'] ?? null);
        if (null === $file) {
            return;
        }

        $this->attach($block, $file);
    }

    // A language's own video gets its still as that language's poster, only on video change and over an existing poster
    public function importTranslated(Block $block, string $locale, ?string $before, ?string $after): void
    {
        $media = $block->getMedias()->first() ?: null;
        if ('video_iframe' !== $block->getKind() || null === $this->mediaTranslator || !$media instanceof Media || (string) $before === (string) $after) {
            return;
        }

        if (null === $after || '' === trim($after)) {
            $this->mediaTranslator->stageFile($media, $locale, null, true);

            return;
        }

        $file = $this->fetch($after);
        if (null !== $file) {
            $this->mediaTranslator->stageFile($media, $locale, $file);
        }
    }

    // Downloads the first answering still as a temporary upload, null when none is available
    public function fetch(?string $url): ?File
    {
        $video = VideoPlatform::resolve($url);
        if (null === $video) {
            return null;
        }

        foreach ($video->posterUrls() as $posterUrl) {
            $file = $this->download($posterUrl);
            if (null !== $file) {
                return $file;
            }
        }

        return null;
    }

    // A missing "maxresdefault" answers 404, which is an expected outcome here rather than a failure - hence the next candidate instead of an exception
    private function download(string $url): ?File
    {
        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => self::TIMEOUT,
                'max_duration' => self::TIMEOUT,
            ]);

            if (200 !== $response->getStatusCode()) {
                return null;
            }

            $content = $response->getContent();
        } catch (\Throwable $exception) {
            $this->logger?->warning('Video poster import failed: ' . $exception->getMessage(), ['url' => $url]);

            return null;
        }

        if ('' === $content || strlen($content) > self::MAX_BYTES) {
            return null;
        }

        return $this->toTemporaryFile($content);
    }

    // Written to disk first so the mime type is read from bytes, as on upload
    private function toTemporaryFile(string $content): ?File
    {
        $path = tempnam(sys_get_temp_dir(), 'ui_poster_');
        if (false === $path) {
            return null;
        }

        // Registered as soon as the file exists rather than once it is written: a failed write - a full disk, a quota - would otherwise leave a 0-byte file the sweep knows nothing about
        $this->temporaryPaths[] = $path;

        if (false === file_put_contents($path, $content)) {
            return null;
        }

        $file = new File($path);
        if (!str_starts_with((string) $file->getMimeType(), 'image/')) {
            unlink($path);

            return null;
        }

        return $file;
    }

    // Replaces the existing poster, as a second row would leave the template to guess which one is the poster
    private function attach(Block $block, File $file): void
    {
        $media = $block->getMedias()->first() ?: null;

        if (!$media instanceof Media) {
            $media = new Media();
            $block->addMedia($media);
        }

        $media->setFile($file);
    }
}
