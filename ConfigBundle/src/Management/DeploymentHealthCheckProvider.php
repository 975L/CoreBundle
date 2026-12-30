<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Management;

use c975L\ConfigBundle\Entity\HealthCheckResult;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\DeploymentClient;
use c975L\ConfigBundle\Service\HostResolver;
use c975L\ConfigBundle\Service\SiteUrlResolver;
use c975L\ConfigBundle\Service\SslCertificateClient;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;

// Silent deployment checks, http to https redirect, real 404 page, and no second copy under www or apex
class DeploymentHealthCheckProvider implements HealthCheckProviderInterface
{
    // Deliberately a fixed url rather than a random one: the same path is probed on every run, so it reads as this check in the access logs instead of as a rotating stream of unexplained 404s
    private const string NOT_FOUND_PROBE_PATH = '/c975l-health-check-404-probe';

    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly SiteUrlResolver $siteUrlResolver,
        private readonly DeploymentClient $deploymentClient,
        private readonly TranslatorInterface $translator,
        private readonly HostResolver $hostResolver,
        private readonly SslCertificateClient $sslCertificateClient,
    ) {
    }

    public function getKind(): string
    {
        return 'deployment';
    }

    public function runChecks(): array
    {
        $siteUrl = $this->siteUrlResolver->siteUrl();
        if (null === $siteUrl) {
            return [];
        }

        $rows = [];
        // Nothing to redirect *to* on a site not served over https in the first place - that's SslCertificateHealthCheckProvider's territory, and it skips itself the same way
        if (str_starts_with($siteUrl, 'https://')) {
            $rows[] = $this->checkHttpsRedirect($siteUrl);
        }

        $rows[] = $this->checkNotFoundPage($siteUrl);

        return array_merge($rows, $this->checkHostVariant($siteUrl));
    }

    // The other www or apex spelling must redirect to "site-url" host, else search engines split the site in two
    private function checkHostVariant(string $siteUrl): array
    {
        $host = parse_url($siteUrl, \PHP_URL_HOST);
        if (!\is_string($host) || '' === $host) {
            return [];
        }

        $variantHost = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.' . $host;
        $url = str_replace('://' . $host, '://' . $variantHost, $siteUrl) . '/';
        $label = $this->translator->trans('label.health_check_deployment_host_variant', [], 'config');

        try {
            $response = $this->deploymentClient->fetchWithoutRedirect($url);
        } catch (TooManyRequestsHttpException $e) {
            return [$this->errorRow($url, $label, $e)];
        } catch (\Throwable $e) {
            return [$this->judgeUnreachableVariant($url, $label, $variantHost, $e)];
        }

        return [$this->judgeHostVariant($url, $label, $variantHost, $host, $response)];
    }

    // Unresolved host passes, but a resolving one refusing connections fails, as Googlebot treats robots.txt as blocked
    private function judgeUnreachableVariant(string $url, string $label, string $variantHost, \Throwable $exception): array
    {
        if (!$this->hostResolver->resolves($variantHost)) {
            return $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_host_variant_absent', ['%host%' => $variantHost]);
        }

        // Names what the certificate covers, pointing at reissuing it for both host spellings, or says it is unexplained
        $names = $this->certificateNames($variantHost);

        return [] !== $names && !$this->certificateCovers($names, $variantHost)
            ? $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_host_variant_certificate', ['%host%' => $variantHost, '%names%' => implode(', ', $names)], ['issue' => 'host-variant-certificate', 'certificateNames' => $names])
            : $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_host_variant_unreachable', ['%host%' => $variantHost, '%message%' => $exception->getMessage()], ['issue' => 'host-variant-unreachable', 'error' => $exception->getMessage()]);
    }

    // Hostnames of the variant's certificate, empty if unreadable, which only costs the explanation
    private function certificateNames(string $host): array
    {
        try {
            return $this->sslCertificateClient->fetchSubjectNames($host);
        } catch (\Throwable) {
            return [];
        }
    }

    // Whether the certificate covers the host, "*.example.com" never covering the apex
    private function certificateCovers(array $names, string $host): bool
    {
        $host = strtolower($host);
        $parent = str_contains($host, '.') ? substr($host, strpos($host, '.') + 1) : null;

        return array_any($names, fn ($name) => $name === $host || (null !== $parent && str_starts_with($name, '*.') && substr($name, 2) === $parent));
    }

    private function judgeHostVariant(string $url, string $label, string $variantHost, string $host, array $response): array
    {
        $status = $response['statusCode'];

        if ($status >= 300 && $status < 400) {
            // A relative Location stays on the variant host, only the final host deciding
            return parse_url((string) $response['location'], \PHP_URL_HOST) === $host
                ? $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_host_variant_redirect_ok', ['%host%' => $variantHost])
                : $this->row($url, $label, HealthCheckResult::STATUS_WARNING, 'label.health_check_host_variant_redirect_elsewhere', ['%url%' => (string) $response['location']], ['issue' => 'host-variant-redirect', 'location' => $response['location']]);
        }

        // Answering anything but content - a 404 from a catch-all vhost, a 500 - leaves no page duplicated, whatever else it says about the server
        if ($status >= 400) {
            return $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_host_variant_absent', ['%host%' => $variantHost]);
        }

        return $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_host_variant_duplicate', ['%host%' => $variantHost], ['issue' => 'host-variant', 'statusCode' => $status]);
    }

    private function checkHttpsRedirect(string $siteUrl): array
    {
        $label = $this->translator->trans('label.health_check_deployment_https', [], 'config');
        $url = 'http://' . substr($siteUrl, \strlen('https://')) . '/';

        try {
            $response = $this->deploymentClient->fetchWithoutRedirect($url);
        } catch (\Throwable $e) {
            return $this->errorRow($url, $label, $e);
        }

        if ($response['statusCode'] < 300 || $response['statusCode'] >= 400) {
            return $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_https_redirect_missing', ['%status%' => $response['statusCode']], ['issue' => 'https-redirect', 'statusCode' => $response['statusCode']]);
        }

        // A relative Location ("/") redirects within http, keeping the visitor unencrypted just as much as an explicit http:// target does
        if (!str_starts_with(strtolower((string) $response['location']), 'https://')) {
            return $this->row($url, $label, HealthCheckResult::STATUS_WARNING, 'label.health_check_https_redirect_insecure', [], ['issue' => 'insecure-redirect', 'location' => $response['location']]);
        }

        return $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_https_redirect_ok');
    }

    // Heuristic warning when the 404 page lacks the site name, skipped without site-name
    private function checkNotFoundPage(string $siteUrl): array
    {
        $label = $this->translator->trans('label.health_check_deployment_not_found', [], 'config');
        $url = $siteUrl . self::NOT_FOUND_PROBE_PATH;

        try {
            $file = $this->deploymentClient->fetch($url);
        } catch (\Throwable $e) {
            return $this->errorRow($url, $label, $e);
        }

        if (404 !== $file['statusCode']) {
            return $this->row($url, $label, HealthCheckResult::STATUS_ERROR, 'label.health_check_not_found_wrong_status', ['%status%' => $file['statusCode']], ['issue' => 'not-404', 'statusCode' => $file['statusCode']]);
        }

        // Compared on the decoded page, Twig writing "L'Atelier" as "L&#039;Atelier"
        $siteName = trim((string) $this->configService->get('site-name'));
        if ('' !== $siteName && !str_contains(mb_strtolower(html_entity_decode($file['content'], \ENT_QUOTES | \ENT_HTML5)), mb_strtolower($siteName))) {
            return $this->row($url, $label, HealthCheckResult::STATUS_WARNING, 'label.health_check_not_found_default_page', [], ['issue' => 'default-404']);
        }

        return $this->row($url, $label, HealthCheckResult::STATUS_OK, 'label.health_check_not_found_ok');
    }

    private function row(string $url, string $label, string $status, string $translationId, array $params = [], array $details = []): array
    {
        return [
            'url' => $url,
            'label' => $label,
            'status' => $status,
            'summary' => $this->translator->trans($translationId, $params, 'config'),
            'details' => $details,
        ];
    }

    // A throttled call is a warning: the check has no verdict, where any other failure is one
    private function errorRow(string $url, string $label, \Throwable $exception): array
    {
        $message = $exception->getMessage();

        return [
            'url' => $url,
            'label' => $label,
            'status' => $exception instanceof TooManyRequestsHttpException ? HealthCheckResult::STATUS_WARNING : HealthCheckResult::STATUS_ERROR,
            'summary' => $this->translator->trans('label.health_check_deployment_call_failed', ['%message%' => $message], 'config'),
            'details' => ['error' => $message],
        ];
    }
}
