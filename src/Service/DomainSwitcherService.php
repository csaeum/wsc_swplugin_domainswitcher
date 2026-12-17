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

use Shopware\Core\Content\Seo\SeoUrl\SeoUrlEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class DomainSwitcherService
{
    /** Platzierungen der Links; jede bekommt ein eigenes utm_content. */
    private const PLACEMENTS = ['header', 'footer', 'cart_hint', 'geo_banner'];

    /**
     * @param EntityRepository<EntityCollection<Entity>> $groupRepository
     * @param EntityRepository<EntityCollection<Entity>> $seoUrlRepository
     */
    public function __construct(
        private readonly EntityRepository $groupRepository,
        private readonly EntityRepository $seoUrlRepository,
        private readonly SystemConfigService $systemConfigService,
    ) {
    }

    /**
     * Gibt alle alternativen Sales Channels der gleichen Gruppe zurück,
     * jeweils mit URL zur entsprechenden Seite im Ziel-Storefront.
     *
     * @param string $currentPath  Aktueller Seitenpfad (z.B. "Hauptprodukt-deutsch/SWDEMO10006"),
     *                             bereits ohne führenden Slash. Bei ESI-Sub-Requests wird dieser
     *                             Pfad vom Haupt-Template als Query-Parameter `wscPath` übergeben.
     *
     * @return array<int, array{id: string, name: string, url: string, urls: array<string, string>, flagEmoji: string, countryIso: string}>
     */
    public function getAlternatives(string $currentPath, SalesChannelContext $salesChannelContext): array
    {
        $currentSalesChannelId = $salesChannelContext->getSalesChannel()->getId();
        $context               = $salesChannelContext->getContext();

        // Gruppe für den aktuellen Sales Channel suchen
        $groupCriteria = new Criteria();
        $groupCriteria->addFilter(
            new EqualsFilter('salesChannels.id', $currentSalesChannelId)
        );
        $groupCriteria->addAssociation('salesChannels.domains');
        $groupCriteria->addAssociation('salesChannels.countries.translations');
        // Standard-Land des Sales Channels laden (für Flaggen-Anzeige)
        $groupCriteria->addAssociation('salesChannels.country');
        // Translations explizit laden, damit getName() den übersetzten Namen liefert
        $groupCriteria->addAssociation('salesChannels.translations');
        $groupCriteria->addFilter(new EqualsFilter('active', true));

        $groups = $this->groupRepository->search($groupCriteria, $context);

        if ($groups->getEntities()->count() === 0) {
            return [];
        }

        /** @var \WSC\WSCPluginSWDomainSwitcher\Core\Content\StorefrontGroup\StorefrontGroupEntity $group */
        $group = $groups->getEntities()->first();

        $alternatives = [];
        $utmConfig    = $this->getUtmConfig($currentSalesChannelId);
        $utmSource    = $this->resolveUtmSource($group->getSalesChannels(), $currentSalesChannelId, $utmConfig['source']);

        foreach ($group->getSalesChannels() ?? [] as $salesChannel) {
            // Aktuellen Sales Channel überspringen
            if ($salesChannel->getId() === $currentSalesChannelId) {
                continue;
            }

            // Inaktive oder im Wartungsmodus befindliche Storefronts überspringen
            if (!$salesChannel->getActive() || $salesChannel->isMaintenance()) {
                continue;
            }

            $domain = $this->getPrimaryDomain($salesChannel);
            if ($domain === null) {
                continue;
            }

            $targetUrl = $this->resolveTargetUrl($currentPath, $salesChannel, $domain, $context);
            [$countryIso, $flagEmoji] = $this->getCountryInfo($salesChannel);

            // getName() liefert den übersetzten Namen wenn Translations geladen sind,
            // getTranslated() ist der Fallback aus dem Translation-Array
            $name = $salesChannel->getName()
                ?? ($salesChannel->getTranslated()['name'] ?? '')
                ?: '';

            $alternatives[] = [
                'id'            => $salesChannel->getId(),
                'name'          => $name,
                'url'           => $targetUrl,
                // Ziel-URL je Platzierung, bei aktivem Tracking mit UTM-Parametern
                'urls'          => $this->buildPlacementUrls($targetUrl, $utmConfig, $utmSource),
                'flagEmoji'     => $flagEmoji,
                'countryIso'    => $countryIso,
                'countryIsoLower' => strtolower($countryIso), // Für CSS-Klasse: fi fi-de
                // Alle Länder des Storefronts – für den Warenkorb-Hinweis
                'countries'     => $this->getAllCountries($salesChannel),
            ];
        }

        return $alternatives;
    }

    /**
     * Gibt alle hreflang-Tags für die aktuelle Seite zurück.
     *
     * Enthält ALLE Sales Channels der Gruppe (inkl. des aktuellen) mit:
     *   - hreflang: BCP-47-Locale des Sales Channels (z.B. "de-DE", "en-GB")
     *   - url:      Kanonische URL der aktuellen Seite im jeweiligen Storefront
     *
     * Zusätzlich wird ein "x-default"-Tag auf den ersten SC der Gruppe gesetzt.
     *
     * @return array<int, array{hreflang: string, url: string}>
     */
    public function getHreflangTags(string $currentPath, SalesChannelContext $salesChannelContext): array
    {
        $currentSalesChannelId = $salesChannelContext->getSalesChannel()->getId();
        $context               = $salesChannelContext->getContext();

        // Gruppe für den aktuellen Sales Channel laden – INKL. language.locale für hreflang
        $groupCriteria = new Criteria();
        $groupCriteria->addFilter(new EqualsFilter('salesChannels.id', $currentSalesChannelId));
        $groupCriteria->addFilter(new EqualsFilter('active', true));
        $groupCriteria->addAssociation('salesChannels.domains');
        $groupCriteria->addAssociation('salesChannels.language.locale');

        $groups = $this->groupRepository->search($groupCriteria, $context);

        if ($groups->getEntities()->count() === 0) {
            return [];
        }

        /** @var \WSC\WSCPluginSWDomainSwitcher\Core\Content\StorefrontGroup\StorefrontGroupEntity $group */
        $group        = $groups->getEntities()->first();
        $hreflangTags = [];

        // Internes Array mit salesChannelId für den x-default-Lookup
        $tagsInternal = [];

        foreach ($group->getSalesChannels() ?? [] as $salesChannel) {
            $isCurrent = ($salesChannel->getId() === $currentSalesChannelId);

            // Inaktive/Wartungs-SCs überspringen – den aktuellen SC immer einschließen
            if (!$isCurrent && (!$salesChannel->getActive() || $salesChannel->isMaintenance())) {
                continue;
            }

            $domain = $this->getPrimaryDomain($salesChannel);
            if ($domain === null) {
                continue;
            }

            $locale = $this->getSalesChannelLocale($salesChannel);
            if ($locale === '') {
                continue;
            }

            $url = $this->resolveTargetUrl($currentPath, $salesChannel, $domain, $context);

            $tagsInternal[] = [
                'hreflang'       => $locale,
                'url'            => $url,
                'salesChannelId' => $salesChannel->getId(),
            ];
        }

        // x-default: explizit gesetzter SC aus der Gruppe oder Fallback auf den ersten SC
        $xDefaultSalesChannelId = $group->getXDefaultSalesChannelId();
        $xDefaultUrl            = null;

        foreach ($tagsInternal as $tag) {
            if ($xDefaultSalesChannelId !== null && $tag['salesChannelId'] === $xDefaultSalesChannelId) {
                $xDefaultUrl = $tag['url'];
                break;
            }
        }

        // Fallback: erste URL in der Liste (bisheriges Verhalten)
        if ($xDefaultUrl === null && !empty($tagsInternal)) {
            $xDefaultUrl = $tagsInternal[0]['url'];
        }

        // salesChannelId aus der Rückgabe entfernen
        foreach ($tagsInternal as $tag) {
            $hreflangTags[] = [
                'hreflang' => $tag['hreflang'],
                'url'      => $tag['url'],
            ];
        }

        if ($xDefaultUrl !== null) {
            $hreflangTags[] = [
                'hreflang' => 'x-default',
                'url'      => $xDefaultUrl,
            ];
        }

        return $hreflangTags;
    }

    /**
     * Liest die konfigurierten Anzeigeeinstellungen aus dem System-Config.
     *
     * @return array{displayModeHeader: string, displayModeFooter: string, showCartHint: bool, flagStyle: string, showInHeader: bool, showInFooter: bool}
     */
    public function getDisplayConfig(string $salesChannelId): array
    {
        return [
            'displayModeHeader' => $this->configString('WSCSWPluginDomainSwitcher.config.displayModeHeader', $salesChannelId, 'both'),
            'displayModeFooter' => $this->configString('WSCSWPluginDomainSwitcher.config.displayModeFooter', $salesChannelId, 'both'),
            'showCartHint' => (bool) ($this->systemConfigService->get(
                'WSCSWPluginDomainSwitcher.config.showCartHint',
                $salesChannelId
            ) ?? true),
            'flagStyle'    => $this->configString('WSCSWPluginDomainSwitcher.config.flagStyle', $salesChannelId, 'emoji'),
            'showInHeader' => (bool) ($this->systemConfigService->get(
                'WSCSWPluginDomainSwitcher.config.showInHeader',
                $salesChannelId
            ) ?? true),
            'showInFooter' => (bool) ($this->systemConfigService->get(
                'WSCSWPluginDomainSwitcher.config.showInFooter',
                $salesChannelId
            ) ?? true),
        ];
    }

    /**
     * Ermittelt die primäre Domain eines Sales Channels (erste aktive Domain).
     */
    private function getPrimaryDomain(SalesChannelEntity $salesChannel): ?string
    {
        $domains = $salesChannel->getDomains();
        $first = $domains?->first();
        if ($first === null) {
            return null;
        }

        return rtrim($first->getUrl(), '/');
    }

    /**
     * Versucht die äquivalente URL im Ziel-Sales-Channel per SEO-URL-Lookup aus der DB aufzulösen.
     *
     * Strategie:
     *   1. Technischen Pfad (z.B. /detail/abc123) über das `pathInfo`-Feld in seo_url nachschlagen
     *      → liefert foreignKey (Entitäts-ID) + routeName
     *   2. Gleiche foreignKey + routeName im Ziel-Sales-Channel suchen → liefert die Ziel-SEO-URL
     *   3. Fallback: Domain-Startseite
     *
     * HINWEIS: app.request.pathInfo liefert in Shopware immer den technischen Pfad (nach SEO-Auflösung),
     * nicht die SEO-URL selbst. Deshalb wird über `pathInfo` gesucht, nicht über `seoPathInfo`.
     */
    private function resolveTargetUrl(
        string $currentPath,
        SalesChannelEntity $targetSalesChannel,
        string $targetDomain,
        Context $context
    ): string {
        // Sicherstellen dass der Pfad mit / beginnt
        $normalizedPath = '/' . ltrim($currentPath, '/');

        // Startseite und interne Shopware-Pfade → Startseite des Ziel-Storefronts
        if ($normalizedPath === '/'
            || str_starts_with($normalizedPath, '/_esi/')
            || str_starts_with($normalizedPath, '/_fragment')
        ) {
            return $targetDomain . '/';
        }

        // Schritt 1: Technischen Pfad über pathInfo-Feld nachschlagen → foreignKey + routeName
        $sourceCriteria = new Criteria();
        $sourceCriteria->addFilter(new EqualsFilter('pathInfo', $normalizedPath));
        $sourceCriteria->addFilter(new EqualsFilter('isCanonical', true));
        $sourceCriteria->setLimit(1);

        $sourceSeoUrls = $this->seoUrlRepository->search($sourceCriteria, $context);

        if ($sourceSeoUrls->getEntities()->count() === 0) {
            // Kein Treffer (z.B. Seite ohne SEO-URL) → Startseite des Ziels
            return $targetDomain . '/';
        }

        $sourceSeoUrl = $sourceSeoUrls->getEntities()->first();
        if (!$sourceSeoUrl instanceof SeoUrlEntity) {
            return $targetDomain . '/';
        }
        $foreignKey = $sourceSeoUrl->getForeignKey();
        $routeName  = $sourceSeoUrl->getRouteName();

        // Schritt 2: Gleiche Entität (foreignKey) im Ziel-Sales-Channel suchen
        $targetCriteria = new Criteria();
        $targetCriteria->addFilter(new EqualsFilter('foreignKey', $foreignKey));
        $targetCriteria->addFilter(new EqualsFilter('routeName', $routeName));
        $targetCriteria->addFilter(new EqualsFilter('salesChannelId', $targetSalesChannel->getId()));
        $targetCriteria->addFilter(new EqualsFilter('isCanonical', true));
        $targetCriteria->setLimit(1);

        $targetSeoUrls = $this->seoUrlRepository->search($targetCriteria, $context);

        if ($targetSeoUrls->getEntities()->count() === 0) {
            // Artikel/Kategorie nicht im Ziel-Storefront vorhanden → Startseite
            return $targetDomain . '/';
        }

        $targetSeoUrl = $targetSeoUrls->getEntities()->first();
        if (!$targetSeoUrl instanceof SeoUrlEntity) {
            return $targetDomain . '/';
        }

        // seoPathInfo ist ohne führenden Slash gespeichert
        $targetSeoPath = ltrim($targetSeoUrl->getSeoPathInfo(), '/');

        return $targetDomain . '/' . $targetSeoPath;
    }

    /**
     * Gibt ISO-Code und Flag-Emoji des Standard-Landes des Sales Channels zurück.
     * Verwendet das im Sales Channel konfigurierte Standard-Land (nicht das erste belieferbare Land).
     *
     * @return array{string, string}
     */
    private function getCountryInfo(SalesChannelEntity $salesChannel): array
    {
        $country = $salesChannel->getCountry();
        if ($country === null) {
            return ['', ''];
        }

        $iso = strtoupper($country->getIso() ?? '');
        if (strlen($iso) !== 2) {
            return [$iso, ''];
        }

        $flagEmoji = $this->buildFlagEmoji($iso);

        return [$iso, $flagEmoji];
    }

    /**
     * Gibt alle Länder eines Sales Channels als strukturiertes Array zurück.
     * Wird für den Warenkorb-Hinweis verwendet (Flagge + Name aller belieferten Länder).
     *
     * @return array<int, array{iso: string, name: string, emoji: string}>
     */
    private function getAllCountries(SalesChannelEntity $salesChannel): array
    {
        $countries = $salesChannel->getCountries();
        if ($countries === null || $countries->count() === 0) {
            return [];
        }

        $result = [];
        foreach ($countries as $country) {
            $iso = strtoupper($country->getIso() ?? '');

            // Übersetzten Ländernamen ermitteln, ISO als Fallback
            $countryName = $country->getName()
                ?? ($country->getTranslated()['name'] ?? '')
                ?: $iso;

            $result[] = [
                'iso'      => $iso,
                'isoLower' => strtolower($iso), // Für CSS-Klasse: fi fi-de
                'name'     => $countryName,
                'emoji'    => (strlen($iso) === 2) ? $this->buildFlagEmoji($iso) : '',
            ];
        }

        return $result;
    }

    /**
     * Gibt den BCP-47-Locale-Code des Sales-Channel-Sprache zurück.
     * Beispiele: "de-DE", "de-AT", "en-GB"
     * Benötigt die Association salesChannels.language.locale.
     */
    private function getSalesChannelLocale(SalesChannelEntity $salesChannel): string
    {
        $language = $salesChannel->getLanguage();
        if ($language === null) {
            return '';
        }

        $locale = $language->getLocale();
        if ($locale === null) {
            return '';
        }

        // Shopware liefert z.B. "de-DE", "en-GB" – passt direkt für hreflang
        return $locale->getCode();
    }

    /**
     * Erzeugt das Flaggen-Emoji aus einem 2-buchstabigen ISO-Ländercode.
     * Beispiel: "DE" → 🇩🇪
     */
    private function buildFlagEmoji(string $isoCode): string
    {
        $offset = 0x1F1E6 - ord('A');

        return mb_chr($offset + ord($isoCode[0])) . mb_chr($offset + ord($isoCode[1]));
    }

    /**
     * Hängt die Parameter an die URL an. Vorhandene Query-Parameter und ein Fragment bleiben erhalten,
     * ein bereits vorhandener Parameter gleichen Namens wird nicht überschrieben.
     *
     * @param array<string, string> $params
     */
    public function appendQueryParameters(string $url, array $params): string
    {
        $fragment = '';
        $hashPos  = strpos($url, '#');
        if ($hashPos !== false) {
            $fragment = substr($url, $hashPos);
            $url      = substr($url, 0, $hashPos);
        }

        $query = '';
        $qPos  = strpos($url, '?');
        if ($qPos !== false) {
            $query = substr($url, $qPos + 1);
            $url   = substr($url, 0, $qPos);
        }

        parse_str($query, $existing);
        $new = array_diff_key($params, $existing);
        if ($new === []) {
            return $url . ($query !== '' ? '?' . $query : '') . $fragment;
        }

        $addition = http_build_query($new, '', '&', PHP_QUERY_RFC3986);

        return $url . '?' . ($query !== '' ? $query . '&' : '') . $addition . $fragment;
    }

    /**
     * Liest die Tracking-Einstellungen (UTM-Parameter) aus dem System-Config.
     *
     * @return array{enabled: bool, source: string, medium: string, campaign: string}
     */
    private function getUtmConfig(string $salesChannelId): array
    {
        return [
            'enabled'  => (bool) ($this->systemConfigService->get(
                'WSCSWPluginDomainSwitcher.config.utmEnabled',
                $salesChannelId
            ) ?? true),
            'source'   => trim($this->configString('WSCSWPluginDomainSwitcher.config.utmSource', $salesChannelId, '')),
            'medium'   => trim($this->configString('WSCSWPluginDomainSwitcher.config.utmMedium', $salesChannelId, 'domain_switcher')),
            'campaign' => trim($this->configString('WSCSWPluginDomainSwitcher.config.utmCampaign', $salesChannelId, 'storefront_switch')),
        ];
    }

    /**
     * Bestimmt utm_source: der konfigurierte Wert, sonst der Host der Domain des aktuellen Storefronts.
     *
     * @param iterable<SalesChannelEntity>|null $salesChannels
     */
    private function resolveUtmSource(?iterable $salesChannels, string $currentSalesChannelId, string $configured): string
    {
        if ($configured !== '') {
            return $configured;
        }

        foreach ($salesChannels ?? [] as $salesChannel) {
            if ($salesChannel->getId() !== $currentSalesChannelId) {
                continue;
            }

            $domain = $this->getPrimaryDomain($salesChannel);
            $host   = $domain !== null ? parse_url($domain, PHP_URL_HOST) : null;

            return is_string($host) ? $host : '';
        }

        return '';
    }

    /**
     * Baut die Ziel-URL je Platzierung. utm_content nennt die Platzierung, damit Matomo und GA4
     * zeigen, welcher Link genutzt wurde. Ohne Tracking bleibt überall die unveränderte URL.
     *
     * @param array{enabled: bool, source: string, medium: string, campaign: string} $utmConfig
     *
     * @return array<string, string>
     */
    private function buildPlacementUrls(string $url, array $utmConfig, string $utmSource): array
    {
        $urls = [];
        foreach (self::PLACEMENTS as $placement) {
            if (!$utmConfig['enabled'] || $utmSource === '') {
                $urls[$placement] = $url;
                continue;
            }

            $urls[$placement] = $this->appendQueryParameters($url, [
                'utm_source'   => $utmSource,
                'utm_medium'   => $utmConfig['medium'],
                'utm_campaign' => $utmConfig['campaign'],
                'utm_content'  => $placement,
            ]);
        }

        return $urls;
    }

    private function configString(string $key, string $salesChannelId, string $default): string
    {
        $value = $this->systemConfigService->get($key, $salesChannelId);

        return is_scalar($value) ? (string) $value : $default;
    }
}
