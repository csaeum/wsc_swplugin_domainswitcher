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
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use WSC\WSCPluginSWDomainSwitcher\Service\DomainSwitcherService;

class DomainSwitcherServiceTest extends TestCase
{
    private DomainSwitcherService $service;

    protected function setUp(): void
    {
        $this->service = new DomainSwitcherService(
            $this->createMock(EntityRepository::class),
            $this->createMock(EntityRepository::class),
            $this->createMock(SystemConfigService::class),
        );
    }

    public function testAppendsParametersToUrlWithoutQuery(): void
    {
        self::assertSame(
            'https://example.test/p/produkt?utm_source=shop.de&utm_content=header',
            $this->service->appendQueryParameters(
                'https://example.test/p/produkt',
                ['utm_source' => 'shop.de', 'utm_content' => 'header']
            )
        );
    }

    public function testKeepsExistingQueryAndFragment(): void
    {
        self::assertSame(
            'https://example.test/p/produkt?color=red&utm_source=shop.de#reviews',
            $this->service->appendQueryParameters(
                'https://example.test/p/produkt?color=red#reviews',
                ['utm_source' => 'shop.de']
            )
        );
    }

    public function testDoesNotOverwriteExistingParameter(): void
    {
        self::assertSame(
            'https://example.test/?utm_source=newsletter&utm_medium=domain_switcher',
            $this->service->appendQueryParameters(
                'https://example.test/?utm_source=newsletter',
                ['utm_source' => 'shop.de', 'utm_medium' => 'domain_switcher']
            )
        );
    }

    public function testEncodesSpecialCharacters(): void
    {
        self::assertSame(
            'https://example.test/?utm_campaign=a%20b%26c',
            $this->service->appendQueryParameters('https://example.test/', ['utm_campaign' => 'a b&c'])
        );
    }

    public function testReturnsUrlUnchangedWithoutParameters(): void
    {
        self::assertSame(
            'https://example.test/p?x=1#a',
            $this->service->appendQueryParameters('https://example.test/p?x=1#a', [])
        );
    }
}
