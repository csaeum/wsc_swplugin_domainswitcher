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

namespace WSC\WSCPluginSWDomainSwitcher\Storefront\Controller;

use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Framework\Routing\StorefrontRouteScope;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use WSC\WSCPluginSWDomainSwitcher\Service\GeoDetectionService;

/**
 * Liefert den Geo-Banner für den aktuellen Besucher als HTML-Ausschnitt.
 *
 * Die Route ist bewusst nicht im HTTP-Cache: Die Antwort hängt von der IP des Besuchers ab,
 * die gecachten Seiten enthalten deshalb nur einen leeren Platzhalter.
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [StorefrontRouteScope::ID]])]
class GeoBannerController extends StorefrontController
{
    private const MAX_PATH_LENGTH = 2048;

    public function __construct(
        private readonly GeoDetectionService $geoDetectionService,
        private readonly SystemConfigService $systemConfigService,
    ) {
    }

    #[Route(
        path: '/wsc/geo-banner',
        name: 'frontend.wsc.geo-banner',
        defaults: [
            'XmlHttpRequest' => true,
            PlatformRequest::ATTRIBUTE_HTTP_CACHE => false,
        ],
        methods: [Request::METHOD_GET]
    )]
    public function banner(Request $request, SalesChannelContext $context): Response
    {
        $path = (string) $request->query->get('path', '/');
        if ($path === '' || $path[0] !== '/' || strlen($path) > self::MAX_PATH_LENGTH) {
            $path = '/';
        }

        $debugMode = (bool) $this->systemConfigService->get(
            'WSCSWPluginDomainSwitcher.config.debugMode',
            $context->getSalesChannelId()
        );

        $banner = $this->geoDetectionService->getGeoBannerData($path, $context, $debugMode);

        if ($banner === null) {
            $response = new Response('', Response::HTTP_NO_CONTENT);
        } else {
            $response = $this->renderStorefront(
                '@WSCSWPluginDomainSwitcher/storefront/layout/wsc-geo-banner-content.html.twig',
                ['wscGeoBanner' => $banner]
            );
        }

        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
