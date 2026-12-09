/*
 * This file is part of wsc_swplugin_domainswitcher.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

const Plugin = window.PluginBaseClass;

/**
 * GeoBannerPlugin – lädt den Geo-Banner für den Besucher und blendet ihn ein.
 *
 * Die Seite ist gecacht und enthält nur einen leeren, versteckten Platzhalter (kein CLS).
 * Das Plugin fragt die nicht gecachte Route frontend.wsc.geo-banner ab. Antwortet sie mit
 * Inhalt, wird er eingesetzt und der Banner eingeblendet. 204 bedeutet: kein Banner für diesen Besucher.
 *
 * Schließen speichert 'wsc_geo_banner_closed' in sessionStorage → Banner
 * bleibt für die Dauer der Browser-Session verborgen.
 */
export default class GeoBannerPlugin extends Plugin {

    static options = {
        /** Route, die den Banner für den Besucher liefert */
        url: '',
        /** Pfad der aktuellen Seite (technischer Shopware-Pfad), bestimmt die Ziel-URL */
        path: '/',
        /** sessionStorage-Schlüssel zum Merken der Schließ-Aktion */
        storageKey: 'wsc_geo_banner_closed',
        /** CSS-Selektor für den Schließen-Button */
        closeSelector: '.wsc-geo-banner__close',
    };

    init() {
        const params = new URLSearchParams(window.location.search);
        // Im Test-Modus (?wsc_geo_test=...) sessionStorage-Prüfung überspringen,
        // damit der Banner immer angezeigt wird – unabhängig vom gespeicherten Zustand
        const testCountry = params.get('wsc_geo_test');

        // Banner bereits in dieser Session geschlossen → nichts laden (außer im Test-Modus)
        if (!testCountry && sessionStorage.getItem(this.options.storageKey) === '1') {
            return;
        }

        const query = new URLSearchParams({ path: this.options.path });
        if (testCountry) {
            query.set('wsc_geo_test', testCountry);
        }

        fetch(`${this.options.url}?${query.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then((response) => (response.status === 200 ? response.text() : ''))
            .then((html) => this._render(html))
            .catch(() => {});
    }

    _render(html) {
        if (!html.trim()) {
            return;
        }

        // The HTML comes from our own storefront route and is rendered by Twig, which escapes all values.
        this.el.innerHTML = html;
        this._showBanner();

        const closeButton = this.el.querySelector(this.options.closeSelector);
        if (closeButton) {
            closeButton.addEventListener('click', this._onClose.bind(this));
        }
    }

    /**
     * Banner einblenden und Seiten-Padding anpassen,
     * damit der Seiteninhalt nicht hinter dem Sticky-Banner verschwindet.
     */
    _showBanner() {
        this.el.style.display = 'block';
        this.el.removeAttribute('aria-hidden');

        // Höhe nach dem Einblenden ermitteln (Browser-Reflow nötig)
        window.requestAnimationFrame(() => {
            document.body.style.paddingTop = this.el.offsetHeight + 'px';
        });
    }

    /**
     * Banner schließen und Entscheidung für diese Session speichern.
     */
    _onClose() {
        this.el.style.display = 'none';
        document.body.style.paddingTop = '0';
        sessionStorage.setItem(this.options.storageKey, '1');
    }
}
