<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

// The e-mail domains the public forms refuse: the site's own "form-sender-denylist" plus the community list of throwaway domains at "form-sender-denylist-source", downloaded nightly by c975l:ui:sender-denylist:update into a file under var/ rather than into a config row - ten thousand domains are no setting anyone edits, and a submission must never wait on a third party
class SenderDenylist
{
    // What "form-sender-denylist-source" holds to say this site keeps its list by hand, an emptied field being written back to its declared url by the next c975l:config:load-all
    public const string NO_SOURCE = 'none';

    // Under var/ rather than in the cache, which a deploy clears: the list would be gone until the next night
    public const string FILE = '/var/SenderDenylist.txt';

    // A domain as the community list writes it, one per line, lowercase
    private const string DOMAIN_PATTERN = '/^[a-z0-9-]+(?:\.[a-z0-9-]+)+$/D';

    // Read once per request, a form validating several e-mail fields reading the file only once
    private ?array $downloaded = null;

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly HttpClientInterface $httpClient,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
    }

    // Whether the domain, or one it belongs to, is denied: "my.id" refuses "lemail.my.id" and every other address under it
    public function isDenied(string $domain): bool
    {
        $denied = $this->siteDomains() + $this->downloadedDomains();
        $labels = explode('.', strtolower(trim($domain, " .\t\n\r")));

        while ([] !== $labels) {
            if (isset($denied[implode('.', $labels)])) {
                return true;
            }

            array_shift($labels);
        }

        return false;
    }

    // Downloads the community list and replaces the stored one, returning how many domains it holds - null when the source config names none. Throws on anything but a readable list, the previous file then staying in place
    public function download(): ?int
    {
        $source = trim((string) $this->configService->get('form-sender-denylist-source'));
        if ('' === $source || self::NO_SOURCE === strtolower($source)) {
            return null;
        }

        $response = $this->httpClient->request('GET', $source, ['timeout' => 30]);
        if ($response->getStatusCode() >= 400) {
            throw new \RuntimeException(sprintf('The sender denylist at "%s" answered %d.', $source, $response->getStatusCode()));
        }

        $domains = array_keys($this->parse($response->getContent(false)));
        if ([] === $domains) {
            throw new \RuntimeException(sprintf('The sender denylist at "%s" holds no readable domain.', $source));
        }

        // Written aside then renamed, so a submission validated meanwhile reads the old list or the new one, never half of it
        $file = $this->projectDir . self::FILE;
        if (false === file_put_contents($file . '.tmp', implode("\n", $domains) . "\n") || !rename($file . '.tmp', $file)) {
            throw new \RuntimeException(sprintf('The sender denylist could not be written to "%s".', $file));
        }
        $this->downloaded = null;

        return \count($domains);
    }

    // The site's own entries, written with or without a leading dot or "@"
    private function siteDomains(): array
    {
        $domains = $this->configService->get('form-sender-denylist');

        return is_array($domains) ? $this->parse(implode("\n", array_filter($domains, is_string(...)))) : [];
    }

    // The community list as last downloaded, none before the first night's run
    private function downloadedDomains(): array
    {
        $file = $this->projectDir . self::FILE;

        return $this->downloaded ??= is_readable($file) ? $this->parse((string) file_get_contents($file)) : [];
    }

    // Domains keyed for a lookup, comments, blank lines and anything not shaped like a domain left out
    private function parse(string $content): array
    {
        $domains = [];
        foreach (explode("\n", strtolower($content)) as $line) {
            $domain = trim($line, " .@\t\r");
            if (1 === preg_match(self::DOMAIN_PATTERN, $domain)) {
                $domains[$domain] = true;
            }
        }

        return $domains;
    }
}
