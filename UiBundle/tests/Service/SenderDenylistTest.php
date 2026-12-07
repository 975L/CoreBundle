<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Tests\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\UiBundle\Service\SenderDenylist;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class SenderDenylistTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/sender-denylist-' . bin2hex(random_bytes(4));
        mkdir($this->projectDir . '/var', 0o777, true);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->projectDir . '/var/*') ?: []);
        rmdir($this->projectDir . '/var');
        rmdir($this->projectDir);
    }

    private function createDenylist(mixed $siteList = [], ?string $source = 'https://example.com/list.conf', ?MockHttpClient $httpClient = null): SenderDenylist
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturnMap([
            ['form-sender-denylist', $siteList],
            ['form-sender-denylist-source', $source],
        ]);

        return new SenderDenylist($configService, $httpClient ?? new MockHttpClient(), $this->projectDir);
    }

    // A domain of the site's own list refuses itself and every subdomain, whatever its case or a leading dot typed in the setting
    public function testASiteDomainRefusesItselfAndItsSubdomains(): void
    {
        $denylist = $this->createDenylist(['.My.Id', '@other.example']);

        $this->assertTrue($denylist->isDenied('my.id'));
        $this->assertTrue($denylist->isDenied('LEmail.my.id'));
        $this->assertTrue($denylist->isDenied('other.example'));
        $this->assertFalse($denylist->isDenied('example.com'));
        $this->assertFalse($denylist->isDenied('notmy.id'));
    }

    // A setting that isn't a list refuses nothing rather than failing the submission
    public function testASiteListThatIsNotAnArrayRefusesNothing(): void
    {
        $this->assertFalse($this->createDenylist('my.id')->isDenied('my.id'));
    }

    // The downloaded list is written to var/, comments and malformed lines left out, and read back by isDenied()
    public function testDownloadStoresTheCommunityListAndRefusesItsDomains(): void
    {
        $httpClient = new MockHttpClient(new MockResponse("# comment\nthrowaway.example\n\nnot a domain\nOTHER.example\n"));
        $denylist = $this->createDenylist([], 'https://example.com/list.conf', $httpClient);

        $this->assertFalse($denylist->isDenied('throwaway.example'));
        $this->assertSame(2, $denylist->download());
        $this->assertSame("throwaway.example\nother.example\n", file_get_contents($this->projectDir . SenderDenylist::FILE));
        $this->assertTrue($denylist->isDenied('throwaway.example'));
        $this->assertTrue($denylist->isDenied('sub.other.example'));
        $this->assertFalse($denylist->isDenied('example.com'));
    }

    // "none" or an emptied source keeps the site's own list alone, nothing fetched
    public function testDownloadDoesNothingWithoutASource(): void
    {
        $httpClient = new MockHttpClient(static fn () => throw new \LogicException('Nothing should be fetched.'));

        $this->assertNull($this->createDenylist([], 'none', $httpClient)->download());
        $this->assertNull($this->createDenylist([], null, $httpClient)->download());
    }

    // A var/ that can't be written to throws rather than reporting a list it never stored
    public function testADownloadThatCannotBeWrittenThrows(): void
    {
        mkdir($this->projectDir . SenderDenylist::FILE . '.tmp');
        $denylist = $this->createDenylist([], 'https://example.com/list.conf', new MockHttpClient(new MockResponse("throwaway.example\n")));

        try {
            $this->expectException(\RuntimeException::class);
            @$denylist->download();
        } finally {
            rmdir($this->projectDir . SenderDenylist::FILE . '.tmp');
        }
    }

    // A source down or answering an error page keeps the previous list rather than emptying it
    public function testAFailedDownloadKeepsThePreviousList(): void
    {
        file_put_contents($this->projectDir . SenderDenylist::FILE, "throwaway.example\n");

        foreach ([new MockResponse('', ['http_code' => 503]), new MockResponse('<html><body>Error</body></html>')] as $response) {
            try {
                $this->createDenylist([], 'https://example.com/list.conf', new MockHttpClient($response))->download();
                $this->fail('A failed download must throw.');
            } catch (\RuntimeException) {
                $this->assertSame("throwaway.example\n", file_get_contents($this->projectDir . SenderDenylist::FILE));
            }
        }
    }
}
