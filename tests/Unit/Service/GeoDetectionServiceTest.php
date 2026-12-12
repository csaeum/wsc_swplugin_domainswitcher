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

namespace WSC\WSCPluginSWDomainSwitcher\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use WSC\WSCPluginSWDomainSwitcher\Service\DomainSwitcherService;
use WSC\WSCPluginSWDomainSwitcher\Service\GeoDetectionService;

class GeoDetectionServiceTest extends TestCase
{
    private const VISITOR_IP = '8.8.8.8';

    /** @var array<string, mixed> */
    private array $config = [];

    private int $matomoCalls = 0;

    protected function setUp(): void
    {
        $this->config = [
            'WSCSWPluginDomainSwitcher.config.geoBannerEnabled' => true,
            'WSCSWPluginDomainSwitcher.config.matomoUrl'        => 'https://matomo.example',
            'WSCSWPluginDomainSwitcher.config.matomoToken'      => 'token',
            'WSCSWPluginDomainSwitcher.config.flagStyle'        => 'emoji',
        ];
        $this->matomoCalls = 0;
    }

    private function service(Request $request, string $matomoCountry = 'at'): GeoDetectionService
    {
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);

        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(fn (string $key) => $this->config[$key] ?? null);

        $client = new MockHttpClient(function () use ($matomoCountry): MockResponse {
            ++$this->matomoCalls;

            return new MockResponse(json_encode(['country_code' => $matomoCountry], JSON_THROW_ON_ERROR));
        });

        $switcher = $this->createStub(DomainSwitcherService::class);
        $switcher->method('getAlternatives')->willReturn([[
            'id'         => 'sc-at',
            'name'       => 'Shop AT',
            'url'        => 'https://example.test/at/',
            'flagEmoji'  => 'AT',
            'countryIso' => 'AT',
        ]]);

        return new GeoDetectionService($config, new NullLogger(), $stack, $client, $switcher);
    }

    private function context(): SalesChannelContext
    {
        $salesChannel = new SalesChannelEntity();
        $salesChannel->setId('sc-de');

        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getSalesChannel')->willReturn($salesChannel);
        $context->method('getContext')->willReturn(Context::createDefaultContext());

        return $context;
    }

    private function request(string $ip, string $query = ''): Request
    {
        return Request::create('/wsc/geo-banner' . $query, 'GET', [], [], [], ['HTTP_X_REAL_IP' => $ip]);
    }

    public function testNoBannerWhenFeatureIsDisabled(): void
    {
        $this->config['WSCSWPluginDomainSwitcher.config.geoBannerEnabled'] = false;

        static::assertNull($this->service($this->request(self::VISITOR_IP))->getGeoBannerData('/', $this->context(), false));
        static::assertSame(0, $this->matomoCalls);
    }

    public function testBannerForVisitorFromAnotherChannelCountry(): void
    {
        $banner = $this->service($this->request(self::VISITOR_IP))->getGeoBannerData('/', $this->context(), false);

        static::assertIsArray($banner);
        static::assertSame('AT', $banner['countryCode']);
        static::assertSame('Shop AT', $banner['shopName']);
        static::assertSame('https://example.test/at/', $banner['targetUrl']);
    }

    public function testNoBannerForVisitorFromOtherCountry(): void
    {
        $service = $this->service($this->request(self::VISITOR_IP), 'ch');

        static::assertNull($service->getGeoBannerData('/', $this->context(), false));
    }

    public function testCountryIsCachedInTheSession(): void
    {
        $service = $this->service($this->request(self::VISITOR_IP));

        $service->getGeoBannerData('/', $this->context(), false);
        $service->getGeoBannerData('/', $this->context(), false);

        static::assertSame(1, $this->matomoCalls);
    }

    public function testTestModeNeedsDebugMode(): void
    {
        $request = $this->request('9.9.9.9', '?wsc_geo_test=AT');
        $this->config['WSCSWPluginDomainSwitcher.config.geoBannerEnabled'] = false;

        static::assertNull($this->service($request)->getGeoBannerData('/', $this->context(), false));
        static::assertNotNull($this->service($request)->getGeoBannerData('/', $this->context(), true));
    }

    public function testNoLookupWithoutPublicVisitorIp(): void
    {
        static::assertNull($this->service($this->request('10.0.0.5'))->getGeoBannerData('/', $this->context(), false));
        static::assertSame(0, $this->matomoCalls);
    }
}
