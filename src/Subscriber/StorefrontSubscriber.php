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

namespace WSC\WSCPluginSWDomainSwitcher\Subscriber;

use Psr\Log\LoggerInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Event\StorefrontRenderEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use WSC\WSCPluginSWDomainSwitcher\Service\DomainSwitcherService;
use WSC\WSCPluginSWDomainSwitcher\Service\GeoDetectionService;

class StorefrontSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly DomainSwitcherService $domainSwitcherService,
        private readonly LoggerInterface $logger,
        private readonly SystemConfigService $systemConfigService,
        private readonly GeoDetectionService $geoDetectionService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            StorefrontRenderEvent::class => 'onStorefrontRender',
        ];
    }

    /**
     * Injiziert Domain-Switcher-Daten in jeden Storefront-Render.
     * Die Variablen `wscDomainSwitcher` und `wscGeoBanner` stehen danach
     * in allen Twig-Templates zur Verfügung.
     */
    public function onStorefrontRender(StorefrontRenderEvent $event): void
    {
        $salesChannelContext = $event->getSalesChannelContext();
        $request             = $event->getRequest();
        $salesChannelId      = $salesChannelContext->getSalesChannel()->getId();

        // Debug-Modus aus der Plugin-Konfiguration auslesen
        $debugMode = (bool) $this->systemConfigService->get(
            'WSCSWPluginDomainSwitcher.config.debugMode',
            $salesChannelId
        );

        /*
         * Seitenpfad ermitteln:
         * - Bei ESI-Sub-Requests (Header/Footer) ist $request->getPathInfo() = '/_esi/global/header'.
         *   Der echte Seitenpfad wird vom Haupt-Template als Query-Parameter `wscPath` übergeben.
         * - Bei direkten Seiten-Requests enthält getPathInfo() bereits den korrekten Pfad.
         *
         * WICHTIG: app.request.pathInfo liefert den technischen Shopware-Pfad (z.B. /detail/abc123),
         * nicht die SEO-URL. Der DomainSwitcherService sucht daher über das `pathInfo`-Feld
         * in der seo_url-Tabelle – inklusive führendem Slash.
         */
        $currentPath = $request->query->get('wscPath') ?? $request->getPathInfo();

        if ($debugMode) {
            $this->logger->info('[WSC DomainSwitcher] onStorefrontRender', [
                'salesChannelId' => $salesChannelId,
                'rawPath'        => $request->getPathInfo(),
                'resolvedPath'   => $currentPath,
            ]);
        }

        // hreflang-Tags und Geo-Banner nur für den Haupt-Render, nicht für ESI-Sub-Requests
        $isEsiRequest = str_starts_with($request->getPathInfo(), '/_esi/');

        try {
            $alternatives  = $this->domainSwitcherService->getAlternatives($currentPath, $salesChannelContext);
            $displayConfig = $this->domainSwitcherService->getDisplayConfig($salesChannelId);
            $hreflangTags  = $isEsiRequest
                ? []
                : $this->domainSwitcherService->getHreflangTags($currentPath, $salesChannelContext);
        } catch (\Throwable $e) {
            // Fehler immer ins Log schreiben – nie den Storefront-Render blockieren
            $this->logger->error('[WSC DomainSwitcher] Fehler beim Ermitteln der Alternativen', [
                'message'        => $e->getMessage(),
                'file'           => $e->getFile(),
                'line'           => $e->getLine(),
                'salesChannelId' => $salesChannelId,
                'exception'      => $e,
            ]);

            return;
        }

        if ($debugMode) {
            $this->logger->info('[WSC DomainSwitcher] Alternativen ermittelt', [
                'count'             => count($alternatives),
                'alternatives'      => $alternatives,
                'displayModeHeader' => $displayConfig['displayModeHeader'],
                'displayModeFooter' => $displayConfig['displayModeFooter'],
            ]);
        }

        $event->setParameter('wscDomainSwitcher', [
            'alternatives'      => $alternatives,
            'displayModeHeader' => $displayConfig['displayModeHeader'],
            'displayModeFooter' => $displayConfig['displayModeFooter'],
            'showCartHint'      => $displayConfig['showCartHint'],
            'flagStyle'         => $displayConfig['flagStyle'],
            'debugMode'         => $debugMode,
            'hreflangTags'      => $hreflangTags,
            'showInHeader'      => $displayConfig['showInHeader'],
            'showInFooter'      => $displayConfig['showInFooter'],
        ]);

        /*
         * Geo-Banner: wird auf jedem Request berechnet (Haupt-Request und ESI-Sub-Request).
         * Der Matomo-API-Call wird per PHP-Session gecacht, daher kein doppelter API-Call.
         * Die frühere Singleton-Lösung funktioniert nicht wenn ESI-Requests als separate
         * HTTP-Requests durch einen Reverse Proxy (z.B. Traefik) ausgeführt werden.
         */
        $geoBannerData = null;
        try {
            $geoBannerData = $this->geoDetectionService->getGeoBannerData(
                $currentPath,
                $salesChannelContext,
                $debugMode
            );
        } catch (\Throwable $e) {
            $this->logger->error('[WSC DomainSwitcher] Fehler beim Geo-Banner', [
                'message'        => $e->getMessage(),
                'file'           => $e->getFile(),
                'line'           => $e->getLine(),
                'salesChannelId' => $salesChannelId,
                'exception'      => $e,
            ]);
        }

        $event->setParameter('wscGeoBanner', $geoBannerData);

        $event->setParameter(
            'wscGeoDebug',
            $debugMode ? $this->geoDetectionService->getDebugInfo() : null
        );
    }
}
