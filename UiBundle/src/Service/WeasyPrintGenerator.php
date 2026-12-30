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
use c975L\UiBundle\Contract\PdfGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Twig\Environment;

// WeasyPrint engine for modern CSS; page size goes into CSS and remote fetching can't be disabled
class WeasyPrintGenerator implements PdfGeneratorInterface
{
    // Enough for a long document on a loaded server, and short enough that a hung binary is not a request held open forever
    private const int TIMEOUT = 60;

    // The footer's size in points
    private const int FOOTER_SIZE = 7;

    // What the command is called when a site says nothing: the name alone, found on the PATH
    private const string DEFAULT_BINARY = 'weasyprint';

    public function __construct(
        private readonly Environment $twig,
        private readonly ConfigServiceInterface $configService,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly float $probeTimeout = 10,
    ) {
    }

    // A setting and not a container parameter: on a managed host the command commonly sits in a virtual environment of its own, and where it sits is something an admin knows and a deployment does not
    private function binary(): string
    {
        $binary = trim((string) $this->configService->get('ui-pdf-weasyprint-path'));

        return '' === $binary ? self::DEFAULT_BINARY : $binary;
    }

    public function render(string $template, array $context = [], array $options = []): string
    {
        return $this->renderHtml($this->twig->render($template, $context), $options);
    }

    public function renderHtml(string $html, array $options = []): string
    {
        $basePath = $options['basePath'] ?? $this->projectDir . '/public/';

        // "-" twice: the markup goes in on the standard input and the file comes back on the standard output, so nothing is written to disk for a document that is served straight back
        $process = new Process([$this->binary(), '-', '-', '--encoding', 'utf-8', '--base-url', $basePath]);
        $process->setInput($this->withPageRule($html, $options));
        $process->setTimeout(self::TIMEOUT);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return $process->getOutput();
    }

    // Whether the binary exists; a slow one still counts, so a loaded server doesn't switch engines
    public function isAvailable(): bool
    {
        $process = new Process([$this->binary(), '--version']);
        $process->setTimeout($this->probeTimeout);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return true;
        }

        return $process->isSuccessful();
    }

    // Appends @page size and footer CSS, without replacing the template's margins
    /** @param array<string, mixed> $options */
    private function withPageRule(string $html, array $options): string
    {
        $rule = $this->sizeRule($options) . $this->footerRule($options['footer'] ?? null);

        if ('' === $rule) {
            return $html;
        }

        $rule = '<style>' . $rule . '</style>';

        return str_contains($html, '</head>')
            ? str_replace('</head>', $rule . '</head>', $html)
            : $rule . $html;
    }

    // The @page size rule, empty when no paper is asked for
    /** @param array<string, mixed> $options */
    private function sizeRule(array $options): string
    {
        $paper = $options['paper'] ?? null;

        if (null === $paper) {
            return '';
        }

        $size = \is_array($paper)
            ? sprintf('%smm %smm', $paper[0], $paper[1])
            : $paper . ('landscape' === ($options['orientation'] ?? 'portrait') ? ' landscape' : '');

        return sprintf('@page { size: %s; }', $size);
    }

    // Footer as a bottom margin box with page counters and logo, the whole line being one link
    private function footerRule(?string $footer): string
    {
        if (null === $footer || '' === $footer) {
            return '';
        }

        $url = null === PdfFooterLogo::split($footer) ? '' : trim((string) $this->configService->get('site-url'));
        $link = '' === $url ? '' : sprintf(' -weasy-link: url(%s);', $this->cssString($url));

        // One logo at most, as Dompdf draws it
        $logo = PdfFooterLogo::find($this->projectDir);
        $footer = null === $logo ? PdfFooterLogo::strip($footer) : implode(PdfFooterLogo::MARKER, PdfFooterLogo::split($footer) ?? [$footer]);
        $content = strtr($this->cssString($footer), [
            '{page}' => '" counter(page) "',
            '{pages}' => '" counter(pages) "',
            PdfFooterLogo::MARKER => null === $logo ? '' : sprintf('" url(%s) "', $logo->dataUri(self::FOOTER_SIZE * PdfFooterLogo::HEIGHT)),
        ]);

        return sprintf('@page { @bottom-center { content: %s; font-size: %spt; color: #555;%s } }', $content, self::FOOTER_SIZE, $link);
    }

    // A quoted CSS string, escaped so the text can neither close the string nor the style element
    private function cssString(string $text): string
    {
        return '"' . strtr($text, ['\\' => '\\\\', '"' => '\\"', "\n" => ' ', "\r" => ' ', '<' => '\\3C ']) . '"';
    }
}
