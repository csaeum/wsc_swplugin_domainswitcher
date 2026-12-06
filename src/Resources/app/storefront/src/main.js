/*
 * This file is part of wsc_swplugin_domainswitcher.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

// Domain-Switcher – statische Links benötigen kein eigenes JS.
// Styles werden als statische CSS-Datei über meta.html.twig geladen
// (src/Resources/public/storefront/css/domain-switcher.css).

// Geo-Banner: per JS nach Seitenload einblenden (kein CLS)
import GeoBannerPlugin from './geo-banner/geo-banner.plugin';

window.PluginManager.register(
    'GeoBanner',
    GeoBannerPlugin,
    '[data-geo-banner]'
);
