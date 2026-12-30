<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\UiBundle\Testing;

use c975L\UiBundle\Service\HeadlessChrome;
use HeadlessChromium\Browser;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Exception\CommunicationException;
use HeadlessChromium\Exception\EvaluationFailed;
use HeadlessChromium\Exception\OperationTimedOut;
use HeadlessChromium\Exception\TargetDestroyed;
use HeadlessChromium\Page;
use PHPUnit\Framework\TestCase;

// Runs bundle javascript in real Chrome, as emulated DOMs lay nothing out; in src/ so satellite bundles can extend it
abstract class JsCase extends TestCase
{
    private const string CHROME = '/usr/bin/google-chrome';

    // How long a scenario may take to settle before it is called a failure rather than left hanging the suite
    private const int TIMEOUT_MS = 5000;

    // The code Chrome answers with for a session it no longer knows, heard before chrome-php has read that the session went away
    private const string SESSION_NOT_FOUND = '-32001';

    private static ?Browser $browser = null;

    private static ?Page $page = null;

    private static ?string $docroot = null;

    private static ?int $port = null;

    /** @var resource|null */
    private static $server;

    private static int $copies = 0;

    // Bundle trees already copied under the docroot, as absolute root => the name they are served under
    /** @var array<string, string> */
    private static array $published = [];

    protected function setUp(): void
    {
        if (!class_exists(BrowserFactory::class)) {
            $this->markTestSkipped('chrome-php/chrome is needed to run this bundle\'s javascript.');
        }

        if (!is_executable(self::CHROME)) {
            $this->markTestSkipped('google-chrome is needed to run this bundle\'s javascript.');
        }
    }

    // Mounts the fixture, starts the named controllers over it, runs the probe against it and returns what the probe answered
    /**
     * @param array<string, string> $controllers identifier => module, bare for this bundle's assets/js, path from the repository root otherwise
     * @param array<string, mixed>  $options     scripts, styles, css, settle and timeout
     */
    protected function observe(string $html, array $controllers, string $probe, array $options = []): mixed
    {
        try {
            $answer = $this->runScenario($html, $controllers, $probe, $options);
        } catch (TargetDestroyed | EvaluationFailed | OperationTimedOut $failure) {
            if ($failure instanceof EvaluationFailed && !str_contains($failure->getMessage(), self::SESSION_NOT_FOUND)) {
                throw $failure;
            }

            // The shared tab died or left a message unanswered while its scenario still runs, so every later scenario would read the same dead or crossed session
            $this->reopen();
            $answer = $this->runScenario($html, $controllers, $probe, $options);
        }

        if (true !== ($answer['ok'] ?? false)) {
            $this->fail((string) ($answer['error'] ?? 'The scenario answered nothing at all.'));
        }

        return $answer['value'];
    }

    // One attempt at a scenario: its libraries are put on the page, where put() loads live, then the scenario runs against it
    /** @return array<string, mixed> */
    private function runScenario(string $html, array $controllers, string $probe, array $options): array
    {
        $this->preload($options);

        return $this->evaluate($this->scenario($html, $probe, $controllers, $options), (int) ($options['timeout'] ?? self::TIMEOUT_MS));
    }

    // Classic scripts and stylesheets belong to the page rather than to the scenario: they are the vendored libraries, they define globals, and loading one per scenario would be the only slow thing here
    private function preload(array $options): void
    {
        foreach ($options['scripts'] ?? [] as $script) {
            $this->put($script, 'script');
        }

        foreach ($options['styles'] ?? [] as $style) {
            $this->put($style, 'stylesheet');
        }
    }

    // Controllers started over the fixture, and plain modules such as block-picker.js and pointer-sort.js passed to the probe as its second argument
    /** @return array{0: string, 1: string} */
    private function imports(array $controllers, array $options): array
    {
        // A module keeps its top-level state as long as the document lives, so a scenario testing first-time behaviour, such as map.js caching, asks for its own copy
        $fresh = ($options['fresh'] ?? false) ? '?copy=' . ++self::$copies : '';

        $registrations = [];
        foreach ($controllers as $identifier => $module) {
            $registrations[] = sprintf('app.register(%s, (await import(%s)).default);', json_encode($identifier), json_encode($this->url($module) . $fresh));
        }

        $modules = [];
        foreach ($options['modules'] ?? [] as $name => $module) {
            $modules[] = sprintf('%s: await import(%s)', json_encode($name), json_encode($this->url($module)));
        }

        return [implode("\n                    ", $registrations), '{ ' . implode(', ', $modules) . ' }'];
    }

    // Bundle whose assets a test drives, overridden by satellite bundles; a bare module name is looked up in its assets/js, a path in its own tree
    protected function bundleRoot(): string
    {
        return self::uiRoot();
    }

    // The url a file is served from, for a controller taking one as a value.
    protected function url(string $path): string
    {
        $this->page();

        // Stimulus is the one thing served outside any bundle, every controller of every bundle importing the same copy
        if (!str_starts_with($path, 'vendor/')) {
            // A controller is named by its module alone, anything else by the path its bundle ships it at
            $path = $this->publish($this->bundleRoot()) . '/' . (str_contains($path, '/') ? ltrim($path, '/') : 'assets/js/' . $path . '.js');
        }

        return sprintf('http://127.0.0.1:%d/%s', self::$port, $path);
    }

    // Reads a file the bundle under test ships, for a test asserting on what it contains rather than on what it does.
    protected function shipped(string $path): string
    {
        return (string) file_get_contents($this->bundleRoot() . '/' . $path);
    }

    // The scenario: a container of its own, an Application rooted on it, and both taken back down afterwards, so nothing a test leaves behind can reach the next one on this shared page
    private function scenario(string $html, string $probe, array $controllers, array $options): string
    {
        [$registrations, $modules] = $this->imports($controllers, $options);

        $settle = isset($options['settle'])
            ? sprintf('new Promise((r) => setTimeout(r, %d))', (int) $options['settle'])
            : 'new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)))';

        // Stimulus swallows what a controller throws while connecting and only logs it, which would reach a test as "nothing happened" rather than as the error it is
        return sprintf(
            'window.__out = null; (async () => {
                // The page is shared by the whole run: clears the cookies and whatever the previous scenario appended to the body
                for (const pair of document.cookie.split(";")) {
                    const name = pair.split("=")[0].trim();
                    if (name) { document.cookie = name + "=;max-age=0;path=/"; }
                }
                const untouched = new Set(document.body.children);

                // Back to the top, as scenarios read scroll positions and aim pointers at coordinates
                window.scrollTo(0, 0);

                // Releases the click pointer-sort.js would swallow after a drag of the previous scenario (see suppressNextClick)
                document.dispatchEvent(new PointerEvent("pointerdown", { bubbles: true }));

                // Closes open dialogs, whose backdrop would answer every hit test
                for (const dialog of document.querySelectorAll("dialog[open]")) { dialog.close(); }

                // Restores the storages a scenario may have overridden, from the descriptors saved at opening as deleting these own properties would destroy them
                for (const [name, descriptor] of Object.entries(window.__storage)) { Object.defineProperty(window, name, descriptor); }
                try { window.localStorage.clear(); window.sessionStorage.clear(); } catch { /* a browser refusing it for real */ }

                // Restores the globals a scenario may have stubbed: media queries, network, animation frames
                for (const [name, value] of Object.entries(window.__globals)) { window[name] = value; }

                const box = document.createElement("div");
                let app = null;
                let mount = null;
                let answer = null;
                try {
                    // The setup to run before a controller connects: reset, stub or media query
                    %s

                    const style = document.createElement("style");
                    style.textContent = %s;
                    box.appendChild(style);

                    mount = document.createElement("div");
                    mount.innerHTML = %s;
                    box.appendChild(mount);
                    document.body.appendChild(box);

                    const { Application } = await import(%s);
                    app = new Application(mount);
                    let thrown = null;
                    app.handleError = (error) => { thrown = thrown || error; };
                    %s
                    app.start();
                    await %s;
                    if (thrown) { throw thrown; }

                    const mod = %s;
                    const value = await (async (root, mod) => { %s })(mount, mod);
                    answer = { ok: true, value: value === undefined ? null : value };
                } catch (error) {
                    answer = { ok: false, error: String(error && error.stack ? error.stack : error) };
                } finally {
                    // Emptied while the application still runs, as stopping it or detaching its root would leave the controllers connected for the next scenario
                    mount?.replaceChildren();
                    await new Promise((r) => setTimeout(r, 0));
                    app?.stop();
                    box.remove();

                    // Removes what a library appended to the body, unless a module keeps a reference to its own element for the life of the page
                    if (%s) {
                        for (const element of [...document.body.children]) {
                            if (!untouched.has(element)) { element.remove(); }
                        }
                    }

                    // Answered last, so nothing is read back before the scenario has finished clearing up after itself
                    window.__out = JSON.stringify(answer);
                }
            })(); void 0;',
            (string) ($options['before'] ?? ''),
            json_encode((string) ($options['css'] ?? '')),
            json_encode($html),
            json_encode($this->url('vendor/stimulus.js')),
            $registrations,
            $settle,
            $modules,
            $probe,
            json_encode(!($options['keepBody'] ?? false))
        );
    }

    // The probe answers on window and the scenario ends on void 0, so chrome-php does not await a promise within its 5s and skip the loop and failure message below
    private function evaluate(string $js, int $timeout): array
    {
        $page = $this->page();
        $page->evaluate($js)->getReturnValue();

        $deadline = microtime(true) + $timeout / 1000;
        while (microtime(true) < $deadline) {
            $out = $page->evaluate('window.__out')->getReturnValue();

            if (null !== $out) {
                return json_decode((string) $out, true, 512, \JSON_THROW_ON_ERROR);
            }

            usleep(2000);
        }

        // The scenario keeps running on the shared page: its late answer would be read back by the next one, and its clean-up would take away what the next one put in the body
        $this->reopen();

        return ['ok' => false, 'error' => sprintf('The scenario never answered within %d ms - something it awaits never settles.', $timeout)];
    }

    // Puts a vendored library on the page and awaits it, again for every scenario asking, since a scenario may leave its own stub on the global
    private function put(string $path, string $kind): void
    {
        $url = $this->url($path);

        $this->page()->evaluate(sprintf(
            'window.__ready = window.__ready || {}; (() => {
                const element = document.createElement(%s);
                element.onload = () => { window.__ready[%s] = true; };
                %s
                document.head.appendChild(element);
            })();',
            json_encode('script' === $kind ? 'script' : 'link'),
            json_encode($path),
            'script' === $kind
                ? sprintf('element.src = %s;', json_encode($url))
                : sprintf('element.rel = "stylesheet"; element.href = %s;', json_encode($url))
        ))->getReturnValue();

        $deadline = microtime(true) + self::TIMEOUT_MS / 1000;
        while (microtime(true) < $deadline) {
            if (true === $this->page()->evaluate(sprintf('window.__ready[%s] === true', json_encode($path)))->getReturnValue()) {
                return;
            }

            usleep(2000);
        }

        $this->fail(sprintf('"%s" never finished loading in the page.', $path));
    }

    // One browser, server and page per run for speed, served over http since file:// has no cookie jar and data: url modules cannot resolve relative imports
    private function page(): Page
    {
        if (null !== self::$page) {
            return self::$page;
        }

        // The docroot and its server are made once and never again: self::$published names the bundles copied under that docroot, so a second one would leave every one of them unserved
        if (null === self::$docroot) {
            $docroot = sys_get_temp_dir() . '/jscase-' . bin2hex(random_bytes(6));
            mkdir($docroot . '/vendor', 0o777, true);
            copy(__DIR__ . '/stimulus.js', $docroot . '/vendor/stimulus.js');
            file_put_contents($docroot . '/index.html', '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>c975L</title></head><body></body></html>');

            // The browser outlives test classes and closes with the process; registered before asking for the server so a failed attempt still removes its temporary docroot
            register_shutdown_function(static function () use ($docroot): void {
                self::$browser?->close();
                self::$browser = null;
                self::$page = null;

                if (\is_resource(self::$server)) {
                    proc_terminate(self::$server);
                    proc_close(self::$server);
                    self::$server = null;
                }

                self::remove($docroot);
            });

            self::$port = $this->serve($docroot);

            // Published only once the server answers: a serve() that throws leaves the guard above open, so the next test makes the whole thing again instead of navigating to port 0 for the rest of the run
            self::$docroot = $docroot;
        }

        self::$browser = self::launch();

        // Shared only once it is fully set up: a page whose mounting throws would otherwise leave the guard above handing that half-built page to every scenario left in the run
        return self::$page = $this->openPage();
    }

    // A tab of the run's browser, brought to the state every scenario is written against. Protected so a test describing the harness can refuse to open one and watch what the failure leaves behind
    protected function openPage(): Page
    {
        $page = self::$browser?->createPage() ?? throw new \RuntimeException('No browser is open to make a page on.');
        $page->navigate(sprintf('http://127.0.0.1:%d/', self::$port))->waitForNavigation();

        // Denies navigator.webdriver so bot-hiding libraries, such as vanilla-cookieconsent's "hideFromBots", behave as for a visitor without changing bundle config
        $page->evaluate('Object.defineProperty(navigator, "webdriver", { get: () => false, configurable: true });')->getReturnValue();

        // Kept aside while nothing has touched them, so a scenario standing in for a browser that refuses storage - or for a network, a request, a media query - can be undone before the next one starts
        $page->evaluate('window.__storage = { localStorage: Object.getOwnPropertyDescriptor(window, "localStorage"), sessionStorage: Object.getOwnPropertyDescriptor(window, "sessionStorage") };
            window.__globals = { matchMedia: window.matchMedia, fetch: window.fetch, XMLHttpRequest: window.XMLHttpRequest, open: window.open };')->getReturnValue();

        return $page;
    }

    // The run's shared tab, for tests of the harness only; named apart from page(), which any bundle's test class may shadow with its own helper
    protected function tab(): Page
    {
        return $this->page();
    }

    // A browser and a tab of their own, the ones the run had being past answering. Taken down first, and whatever that throws swallowed: what is being cleared up here is exactly what has just died
    private function reopen(): void
    {
        try {
            self::$browser?->close();
        } catch (\Throwable) {
            // The browser this page belonged to is what went away
        }

        self::$browser = null;
        self::$page = null;

        $this->page();
    }

    // Opens the browser, retrying once since a cold CI launch can die before the first message, while a truly broken Chrome still fails the suite
    private static function launch(int $attempts = 2): Browser
    {
        try {
            return HeadlessChrome::launch(self::CHROME, static::browserOptions());
        } catch (\Exception $exception) {
            if ($attempts <= 1 || !self::diedOnItsWayUp($exception)) {
                throw $exception;
            }

            // Left the time to give back what the dead process still held
            usleep(500000);

            return self::launch($attempts - 1);
        }
    }

    // What the browser is launched with, protected so a test describing the harness can make a launch fail on its way up
    /** @return array<string, mixed> */
    protected static function browserOptions(): array
    {
        return [
            'headless' => true,
            // Same reason as LayoutAuditor: the sandbox refuses to start for the user a CI image runs as
            'noSandbox' => true,
            'windowSize' => [1200, 900],
            // A small /dev/shm kills Chrome tabs silently, and headless Chrome has no graphics card, so MapLibre's WebGL is drawn by the processor
            'customFlags' => ['--disable-dev-shm-usage', '--use-angle=swiftshader', '--enable-unsafe-swiftshader'],
        ];
    }

    // A launch worth trying again: chrome-php wraps the startup timeout into a plain RuntimeException, so the timeout is looked for behind it too (run 42107645886)
    private static function diedOnItsWayUp(\Throwable $exception): bool
    {
        return $exception instanceof CommunicationException
            || $exception instanceof OperationTimedOut
            || $exception->getPrevious() instanceof OperationTimedOut;
    }

    // Copies a bundle's assets under the docroot once and returns their served name, so the bare Stimulus import can be rewritten
    private function publish(string $root): string
    {
        if (isset(self::$published[$root])) {
            return self::$published[$root];
        }

        // This bundle is copied first whatever is under test, as satellites' controllers import from it by name and its name is needed to rewrite those imports
        if ($root !== self::uiRoot()) {
            $this->publish(self::uiRoot());
        }

        $name = basename($root);
        while (\in_array($name, self::$published, true)) {
            $name .= '-';
        }

        self::$published[$root] = $name;
        $docroot = (string) self::$docroot;

        // The copy is where the bare specifiers a controller imports are rewritten towards files a browser that has never heard of an import map can fetch
        $this->mirror($root . '/assets', $docroot . '/' . $name . '/assets', true);
        // The vendored libraries are loaded by url by the very controllers under test, so they are served at the path a site serves them from
        $this->mirror($root . '/public/js', $docroot . '/' . $name . '/public/js', false);
        $this->mirror($root . '/public/css', $docroot . '/' . $name . '/public/css', false);

        return $name;
    }

    // This bundle's root, read from this file's location, never the consumer's layout: installed, it sits in vendor/c975l/ui-bundle with no repository root above
    private static function uiRoot(): string
    {
        return \dirname(__DIR__, 2);
    }

    // Resolves a bare "@c975l/ui-bundle/..." specifier like importmap.php does, looking the file up in assets/js or at the root of assets
    private function resolve(string $module): string
    {
        $ui = self::$published[self::uiRoot()];

        return is_file(self::uiRoot() . '/assets/js/' . $module)
            ? '/' . $ui . '/assets/js/' . $module
            : '/' . $ui . '/assets/' . $module;
    }

    private function mirror(string $from, string $to, bool $rewrite): void
    {
        if (!is_dir($from)) {
            return;
        }

        mkdir($to, 0o777, true);

        foreach (scandir($from) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            if (is_dir($from . '/' . $entry)) {
                $this->mirror($from . '/' . $entry, $to . '/' . $entry, $rewrite);

                continue;
            }

            if (!$rewrite) {
                copy($from . '/' . $entry, $to . '/' . $entry);

                continue;
            }

            $content = str_replace(
                ['"@hotwired/stimulus"', "'@hotwired/stimulus'"],
                '"/vendor/stimulus.js"',
                (string) file_get_contents($from . '/' . $entry)
            );

            // The quote is kept as it was written rather than rewritten with the specifier, a module opened on one quote and closed on the other being a parse error rather than a failed import
            file_put_contents($to . '/' . $entry, preg_replace_callback(
                '#([\'"])@c975l/ui-bundle/([^\'"]+)#',
                fn (array $matched): string => $matched[1] . $this->resolve($matched[2]),
                $content
            ));
        }
    }

    // Random ports are tried until this server answers, as a site server or parallel bin/ci.sh may hold one; protected so tests can watch the failure path
    protected function serve(string $docroot): int
    {
        for ($attempt = 0; $attempt < 20; ++$attempt) {
            $port = $this->port();
            // A port already answering is another server's, which would serve its own files rather than this docroot's
            if (self::answers($port)) {
                $refused = sprintf('port %d already answered by another server', $port);

                continue;
            }

            // $pipes is the by-reference third argument proc_open's signature requires; nothing here writes to the server's stdin
            self::$server = proc_open(
                sprintf('exec php -S 127.0.0.1:%d -t %s', $port, escapeshellarg($docroot)),
                [['pipe', 'r'], ['file', '/dev/null', 'a'], ['file', '/dev/null', 'a']],
                $pipes
            );
            unset($pipes);

            if (!\is_resource(self::$server)) {
                continue;
            }

            // Its own server exits at once on a port taken meanwhile, so the port is only kept while it still runs
            $deadline = microtime(true) + 3;
            while (microtime(true) < $deadline && self::running()) {
                if (self::answers($port, $refused) && self::running()) {
                    return $port;
                }

                usleep(20000);
            }

            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }

        $this->fail(sprintf('No port could be found to serve the javascript fixtures from: %s.', $refused ?? 'no attempt was made'));
    }

    // One port to try, at random among those the suite serves from - protected so a test describing the harness can hand it a port already taken
    protected function port(): int
    {
        return random_int(8300, 8999);
    }

    // Whether its own server still runs, read again on every call
    /** @phpstan-impure */
    private static function running(): bool
    {
        return \is_resource(self::$server) && proc_get_status(self::$server)['running'];
    }

    // Whether a server answers on $port, $refused saying why not
    private static function answers(int $port, ?string &$refused = null): bool
    {
        // Both are by-reference out parameters fsockopen's signature requires; kept for the failure message rather than dropped
        $socket = @fsockopen('127.0.0.1', $port, $code, $message, 0.1);
        if (false === $socket) {
            $refused = sprintf('%s (%d)', $message, $code);

            return false;
        }
        fclose($socket);

        return true;
    }

    private static function remove(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }

            is_dir($path . '/' . $entry) ? self::remove($path . '/' . $entry) : @unlink($path . '/' . $entry);
        }

        @rmdir($path);
    }
}
