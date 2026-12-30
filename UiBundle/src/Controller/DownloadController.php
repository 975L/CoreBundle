<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\Routing\Attribute\Route;

// Serves public/ files as download or inline for disposition control and firewall access; kept separate from PrivateFileResponseFactory
class DownloadController extends AbstractController
{
    // What "asset_file" opens in place, matched on the start of the detected type: a scanned deed, a photograph, a pdf book, a film or a recording
    private const array VIEWABLE_TYPES = ['image/', 'video/', 'audio/', 'application/pdf'];

    // Source code extensions are refused anywhere in the name ("config.php.bak"), "inc" only as the last one
    private const string PHP_LIKE_PATTERN = '/\.(?:(?:php\d*|phtml?|phps|phar)(?:\.|$)|inc$)/i';

    #[Route(
        path: '/download/{file}',
        requirements: ['file' => '[\p{L}0-9\-\_\/]+\.[a-z0-9]{1,10}(?:\.[a-z0-9]{1,10})?'],
        name: 'download_file',
        methods: ['GET']
    )]
    public function downloadFile(string $file): Response
    {
        return $this->serve($file, ResponseHeaderBag::DISPOSITION_ATTACHMENT, false);
    }

    // Serves a file inline; its names are uncontrolled, so this route alone checks path and content type itself
    #[Route(
        path: '/asset/{file}',
        requirements: ['file' => '^.*$'],
        name: 'asset_file',
        methods: ['GET']
    )]
    public function assetFile(string $file): Response
    {
        return $this->serve($file, ResponseHeaderBag::DISPOSITION_INLINE, true);
    }

    // $private marks inline responses, often firewalled, while public downloads may still use shared caches
    private function serve(string $file, string $disposition, bool $private): Response
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/' . ltrim($file, '/');

        // The path must stay under public/, or "../.env" could be read; checked as asked rather than by realpath(), as medias may be symlinked
        if (\in_array('..', explode('/', str_replace('\\', '/', $file)), true)) {
            throw $this->createNotFoundException('Le fichier demandé n\'existe pas.');
        }

        // Never a hidden file nor a source, on either route: the web server refuses them, and this controller reads them off the disk without asking it
        if ($this->isHiddenOrSource($file) || !is_file($filePath)) {
            throw $this->createNotFoundException('Le fichier demandé n\'existe pas.');
        }

        // Opened in place, only what the route exists to show: an ".htaccess", an "index.php" or a ".user.ini" the web server itself refuses to serve would otherwise be read out in clear by anyone
        if ($private && !$this->isViewable($filePath)) {
            throw $this->createNotFoundException('Le fichier demandé n\'existe pas.');
        }

        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition($disposition, basename($filePath));

        // Kept private for firewalled files, with a header stopping AbstractSessionListener from zeroing the cache lifetime
        if ($private) {
            $response->setPrivate();
            $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        }

        $response->setMaxAge(3600);
        $response->headers->addCacheControlDirective('must-revalidate', true);

        return $response;
    }

    // A segment of the path starting with a dot (".env", ".git/config", "a/.htaccess") or a php-like name
    private function isHiddenOrSource(string $file): bool
    {
        $segments = explode('/', str_replace('\\', '/', $file));

        return array_any($segments, static fn (string $segment): bool => str_starts_with($segment, '.')) || 1 === preg_match(self::PHP_LIKE_PATTERN, $file);
    }

    // Type read from content, not extension, against a whitelist so nothing new in public/ slips through
    private function isViewable(string $filePath): bool
    {
        $mimeType = (string) new File($filePath)->getMimeType();

        return array_any(self::VIEWABLE_TYPES, static fn (string $type): bool => str_starts_with($mimeType, $type));
    }
}
