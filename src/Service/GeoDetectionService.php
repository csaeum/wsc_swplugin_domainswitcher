<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_domainswitcher.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSCPluginSWDomainSwitcher\Service;

use Psr\Log\LoggerInterface;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeoDetectionService
{
    /** Schlüssel in der PHP-Session für den gecachten Länder-Code */
    private const SESSION_KEY = 'wsc_geo_country';

    /** Schlüssel in der PHP-Session für die gecachte Matomo-Antwort (nur Debug) */
    private const SESSION_KEY_RESPONSE = 'wsc_geo_matomo_response';

    /** Während getGeoBannerData() gesammelte Debug-Informationen */
    /** @var array<string, mixed> */
    private array $debugInfo = [];

    /**
     * Gibt die beim letzten getGeoBannerData()-Aufruf gesammelten Debug-Daten zurück.
     * Nur im debugMode befüllt und sinnvoll auswertbar.
     *
     * @return array<string, mixed>
     */
    public function getDebugInfo(): array
    {
        return $this->debugInfo;
    }

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly LoggerInterface $logger,
        private readonly RequestStack $requestStack,
        private readonly HttpClientInterface $httpClient,
        private readonly DomainSwitcherService $domainSwitcherService,
    ) {
    }

    /**
     * Ermittelt ob ein Geo-Banner angezeigt werden soll.
     *
     * Ablauf:
     *   1. Test-Modus: ?wsc_geo_test=AT (nur wenn debugMode aktiv) → Matomo/Session überspringen
     *   2. Konfiguration prüfen (Feature aktiv? URL/Token gesetzt?)
     *   3. PHP-Session auf gecachten Länder-Code prüfen
     *   4. Wenn kein Cache: Matomo API aufrufen (serverseitig, Token bleibt server-seitig)
     *   5. Länder-Code gegen Alternativen der Gruppe abgleichen
     *   6. Banner-Daten zurückgeben oder null
     *
     * @return array{countryCode: string, countryIso: string, flagEmoji: string, flagStyle: string, shopName: string, targetUrl: string}|null
     */
    public function getGeoBannerData(
        string $currentPath,
        SalesChannelContext $salesChannelContext,
        bool $debugMode
    ): ?array {
        $salesChannelId = $salesChannelContext->getSalesChannel()->getId();

        // Debug-Infos zurücksetzen
        $this->debugInfo = [
            'source'          => 'unknown',
            'ip'              => null,
            'rawCountryCode'  => null,
            'sessionCacheHit' => false,
            'matomoUrl'       => null,
            'matomoResponse'  => null,
        ];

        // Test-Modus: ?wsc_geo_test=AT – nur bei aktivem Debug-Modus
        // Schreibt den Test-Code in die Session, damit auch ESI-Sub-Requests
        // (die den Query-Parameter nicht kennen) den Testbanner anzeigen.
        if ($debugMode) {
            $testCountryCode = $this->getTestCountryCode();
            if ($testCountryCode !== null) {
                $this->debugInfo['source']         = 'test_mode';
                $this->debugInfo['rawCountryCode'] = $testCountryCode;

                $this->logger->info('[WSC DomainSwitcher] Geo-Banner TEST-MODUS aktiv', [
                    'forcedCountryCode' => $testCountryCode,
                ]);

                // In Session schreiben damit ESI-Sub-Requests denselben Test-Code verwenden
                $this->cacheCountryCode($testCountryCode);

                return $this->buildBannerData($testCountryCode, $currentPath, $salesChannelContext, $salesChannelId);
            }
        }

        // Geo-Banner-Feature muss aktiviert sein
        $geoBannerEnabled = (bool) $this->systemConfigService->get(
            'WSCSWPluginDomainSwitcher.config.geoBannerEnabled',
            $salesChannelId
        );

        if (!$geoBannerEnabled) {
            $this->debugInfo['source'] = 'disabled';

            return null;
        }

        // Matomo-URL und Token müssen konfiguriert sein
        $matomoUrl   = trim($this->configString('WSCSWPluginDomainSwitcher.config.matomoUrl', $salesChannelId, ''));
        $matomoToken = trim($this->configString('WSCSWPluginDomainSwitcher.config.matomoToken', $salesChannelId, ''));

        if ($matomoUrl === '' || $matomoToken === '') {
            $this->debugInfo['source'] = 'no_config';

            return null;
        }

        // Länder-Code ermitteln (aus Session-Cache oder Matomo API)
        $countryCode = $this->resolveCountryCode($matomoUrl, $matomoToken, $debugMode);

        if ($countryCode === null || $countryCode === '') {
            return null;
        }

        return $this->buildBannerData($countryCode, $currentPath, $salesChannelContext, $salesChannelId);
    }

    /**
     * Sucht die passende Alternative für einen Länder-Code und gibt die Banner-Daten zurück.
     *
     * @return array{countryCode: string, countryIso: string, flagEmoji: string, flagStyle: string, shopName: string, targetUrl: string}|null
     */
    private function buildBannerData(
        string $countryCode,
        string $currentPath,
        SalesChannelContext $salesChannelContext,
        string $salesChannelId
    ): ?array {
        // Passende Alternative der Gruppe anhand des Länder-Codes suchen
        $alternatives = $this->domainSwitcherService->getAlternatives($currentPath, $salesChannelContext);

        $matchedAlternative = null;
        foreach ($alternatives as $alternative) {
            // Vergleich über countryIso (Kleinbuchstaben) mit erkanntem Länder-Code
            if (strtolower($alternative['countryIso']) === strtolower($countryCode)) {
                $matchedAlternative = $alternative;
                break;
            }
        }

        if ($matchedAlternative === null) {
            return null;
        }

        // Flaggen-Stil aus der Plugin-Konfiguration
        $flagStyle = $this->configString('WSCSWPluginDomainSwitcher.config.flagStyle', $salesChannelId, 'emoji');

        return [
            'countryCode' => strtoupper($countryCode),
            'countryIso'  => strtolower($countryCode),
            'flagEmoji'   => $matchedAlternative['flagEmoji'],
            'flagStyle'   => $flagStyle,
            'shopName'    => $matchedAlternative['name'],
            'targetUrl'   => $matchedAlternative['url'],
        ];
    }

    /**
     * Liest den Test-Länder-Code aus dem URL-Parameter ?wsc_geo_test=AT.
     * Gibt null zurück wenn der Parameter nicht gesetzt oder ungültig ist.
     */
    private function getTestCountryCode(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return null;
        }

        $testCode = $request->query->get('wsc_geo_test');
        if ($testCode === null || $testCode === '') {
            return null;
        }

        // Nur 2-buchstabige ISO-Codes akzeptieren
        $testCode = strtoupper(trim($testCode));
        if (!preg_match('/^[A-Z]{2}$/', $testCode)) {
            return null;
        }

        return $testCode;
    }

    /**
     * Gibt den 2-buchstabigen ISO-Länder-Code des Besuchers zurück.
     * Ergebnis wird für die Dauer der PHP-Session gecacht.
     */
    private function resolveCountryCode(string $matomoUrl, string $matomoToken, bool $debugMode): ?string
    {
        // Session-Cache prüfen
        try {
            $session = $this->requestStack->getSession();
            if ($session->has(self::SESSION_KEY)) {
                /** @var string|false $cached */
                $cached = $session->get(self::SESSION_KEY);

                // Im Debug-Modus immer IP, Matomo-URL und gespeicherte Antwort anzeigen
                if ($debugMode) {
                    $ip = $this->resolveVisitorIp();
                    $this->debugInfo['ip'] = $ip;

                    if ($ip !== null) {
                        $fullUrl = rtrim($matomoUrl, '/') . '/index.php?' . http_build_query([
                            'module'     => 'API',
                            'method'     => 'UserCountry.getLocationFromIP',
                            'ip'         => $ip,
                            'token_auth' => $matomoToken,
                            'format'     => 'JSON',
                        ]);
                        $this->debugInfo['matomoUrl'] = preg_replace('/token_auth=[^&]+/', 'token_auth=***', $fullUrl);
                    }

                    // Gespeicherte Matomo-Antwort aus Session laden (vom letzten echten API-Call)
                    if ($session->has(self::SESSION_KEY_RESPONSE)) {
                        $this->debugInfo['matomoResponse'] = $session->get(self::SESSION_KEY_RESPONSE);
                    }
                }

                // false = in dieser Session wurde bereits geprüft, kein Treffer
                if ($cached === false || $cached === '' || $cached === 'false') {
                    $this->debugInfo['source']          = 'session_cache';
                    $this->debugInfo['sessionCacheHit'] = true;
                    $this->debugInfo['rawCountryCode']  = '(leer – kein Treffer gecacht)';

                    return null;
                }

                $this->debugInfo['source']          = 'session_cache';
                $this->debugInfo['sessionCacheHit'] = true;
                $this->debugInfo['rawCountryCode']  = (string) $cached;

                return (string) $cached;
            }
        } catch (\Throwable) {
            // Session nicht verfügbar (z.B. CLI) – kein Cache möglich
        }

        // Besucher-IP ermitteln
        $ip = $this->resolveVisitorIp();

        if ($ip === null) {
            $this->debugInfo['source'] = 'no_ip';
            $this->cacheCountryCode('');

            return null;
        }

        $this->debugInfo['source'] = 'matomo_api';
        $this->debugInfo['ip']     = $ip;

        if ($debugMode) {
            $this->logger->info('[WSC DomainSwitcher] Geo-Lookup via Matomo', ['ip' => $ip]);
        }

        // Matomo API serverseitig aufrufen (Token bleibt server-seitig)
        $countryCode = $this->callMatomoApi($matomoUrl, $matomoToken, $ip, $debugMode);

        // Ergebnis in Session cachen (auch null/leer → kein erneuter Call)
        $this->cacheCountryCode($countryCode ?? '');

        return $countryCode;
    }

    /**
     * Ermittelt die echte IP-Adresse des Besuchers.
     * Reihenfolge: X-Real-IP (Traefik/nginx) → X-Forwarded-For → direkte Client-IP.
     */
    private function resolveVisitorIp(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return null;
        }

        // X-Real-IP: von Traefik und nginx direkt gesetzt (enthält immer nur eine IP)
        $realIp = $request->headers->get('X-Real-IP');
        if ($realIp !== null && $this->isValidPublicIp(trim($realIp))) {
            return trim($realIp);
        }

        // X-Forwarded-For: erste (originale) IP verwenden
        $forwarded = $request->headers->get('X-Forwarded-For');
        if ($forwarded !== null) {
            $ips = array_map('trim', explode(',', $forwarded));
            foreach ($ips as $ip) {
                if ($this->isValidPublicIp($ip)) {
                    return $ip;
                }
            }
        }

        // Fallback: direkte Client-IP
        $clientIp = $request->getClientIp();
        if ($clientIp !== null && $this->isValidPublicIp($clientIp)) {
            return $clientIp;
        }

        return null;
    }

    /**
     * Prüft ob eine IP-Adresse gültig und öffentlich (nicht privat/loopback) ist.
     */
    private function isValidPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }

    /**
     * Ruft die Matomo UserCountry.getLocationFromIP API serverseitig auf.
     * Timeout: 2 Sekunden. Bei Fehler: Log + null zurückgeben.
     *
     * @return string|null 2-buchstabiger ISO-Länder-Code (z.B. "AT") oder null bei Fehler
     */
    private function callMatomoApi(
        string $matomoUrl,
        string $matomoToken,
        string $ip,
        bool $debugMode
    ): ?string {
        $url = rtrim($matomoUrl, '/') . '/index.php?' . http_build_query([
            'module'     => 'API',
            'method'     => 'UserCountry.getLocationFromIP',
            'ip'         => $ip,
            'token_auth' => $matomoToken,
            'format'     => 'JSON',
        ]);

        $maskedUrl = preg_replace('/token_auth=[^&]+/', 'token_auth=***', $url);
        $this->debugInfo['matomoUrl'] = $maskedUrl;

        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 2.0,
            ]);

            $data = $response->toArray(false);

            // Raw-Response für Debug-Ausgabe speichern
            $this->debugInfo['matomoResponse'] = $data;

            // Antwort in Session cachen damit sie auch bei späteren Cache-Treffern im Debug sichtbar ist
            try {
                $this->requestStack->getSession()->set(self::SESSION_KEY_RESPONSE, $data);
            } catch (\Throwable) {
                // Session nicht verfügbar – kein Cache
            }

            $countryCode = $data['country_code'] ?? null;

            if (!is_string($countryCode) || strlen($countryCode) !== 2) {
                if ($debugMode) {
                    $this->logger->info('[WSC DomainSwitcher] Matomo: kein gültiger country_code', [
                        'response' => $data,
                    ]);
                }

                return null;
            }

            $this->debugInfo['rawCountryCode'] = strtoupper($countryCode);

            if ($debugMode) {
                $this->logger->info('[WSC DomainSwitcher] Matomo: Länder-Code ermittelt', [
                    'ip'          => $ip,
                    'countryCode' => $countryCode,
                ]);
            }

            return strtoupper($countryCode);
        } catch (\Throwable $e) {
            $this->debugInfo['matomoResponse'] = ['error' => $e->getMessage()];

            if ($debugMode) {
                $this->logger->error('[WSC DomainSwitcher] Matomo API-Fehler', [
                    'message' => $e->getMessage(),
                    'url'     => $maskedUrl,
                ]);
            }

            return null;
        }
    }

    /**
     * Speichert den Länder-Code in der PHP-Session.
     * Leerer String = geprüft, kein gültiger Code gefunden.
     */
    private function cacheCountryCode(string $countryCode): void
    {
        try {
            $this->requestStack->getSession()->set(self::SESSION_KEY, $countryCode);
        } catch (\Throwable) {
            // Session nicht verfügbar – kein Cache
        }
    }

    private function configString(string $key, string $salesChannelId, string $default): string
    {
        $value = $this->systemConfigService->get($key, $salesChannelId);

        return is_scalar($value) ? (string) $value : $default;
    }
}
