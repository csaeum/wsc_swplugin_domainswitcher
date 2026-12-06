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
