import './page/wsc-domain-switcher-list';
import './page/wsc-domain-switcher-detail';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

// Shopware Admin-Modul: Domain Switcher Gruppen-Verwaltung
Shopware.Module.register('wsc-domain-switcher', {
    type: 'plugin',
    name: 'wsc-domain-switcher',
    title: 'wsc-domain-switcher.title',
    description: 'wsc-domain-switcher.title',
    color: '#9AA8B5',
    icon: 'regular-cog',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        list: {
            component: 'wsc-domain-switcher-list',
            path: 'list',
            meta: {
                parentPath: 'sw.settings.index.plugins',
            },
        },
        detail: {
            component: 'wsc-domain-switcher-detail',
            path: 'detail/:id',
            meta: {
                parentPath: 'sw.settings.index.plugins',
            },
            props: {
                default(route) {
                    return { groupId: route.params.id };
                },
            },
        },
        create: {
            component: 'wsc-domain-switcher-detail',
            path: 'create',
            meta: {
                parentPath: 'sw.settings.index.plugins',
            },
        },
    },

    // Eintrag in Einstellungen → Plugins (korrekte API für Shopware 6.6+)
    settingsItem: [
        {
            group: 'plugins',
            to: 'wsc.domain.switcher.list',
            icon: 'regular-cog',
            name: 'wsc-domain-switcher',
            label: 'wsc-domain-switcher.title',
        },
    ],
});
