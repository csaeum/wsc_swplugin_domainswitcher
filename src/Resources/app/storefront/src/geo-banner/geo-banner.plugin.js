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
 * GeoBannerPlugin – blendet den serverseitig gerenderten Geo-Banner ein.
 *
 * Der Banner ist initial per style="display:none" versteckt (kein CLS).
 * Erst nach dem Seitenladen prüft dieses Plugin ob der Besucher den Banner
 * in dieser Session bereits geschlossen hat. Wenn nicht, wird er eingeblendet.
 *
 * Schließen speichert 'wsc_geo_banner_closed' in sessionStorage → Banner
 * bleibt für die Dauer der Browser-Session verborgen.
 */
export default class GeoBannerPlugin extends Plugin {

    static options = {
        /** sessionStorage-Schlüssel zum Merken der Schließ-Aktion */
        storageKey: 'wsc_geo_banner_closed',
        /** CSS-Selektor für den Schließen-Button */
        closeSelector: '.wsc-geo-banner__close',
    };

    init() {
        // Im Test-Modus (?wsc_geo_test=...) sessionStorage-Prüfung überspringen,
        // damit der Banner immer angezeigt wird – unabhängig vom gespeicherten Zustand
        const isTestMode = new URLSearchParams(window.location.search).has('wsc_geo_test');

        // Banner bereits in dieser Session geschlossen → nichts tun (außer im Test-Modus)
        if (!isTestMode && sessionStorage.getItem(this.options.storageKey) === '1') {
            return;
        }

        // Banner einblenden und Body-Padding für Sticky-Kompensation setzen
        this._showBanner();

        // Schließen-Button verdrahten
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
