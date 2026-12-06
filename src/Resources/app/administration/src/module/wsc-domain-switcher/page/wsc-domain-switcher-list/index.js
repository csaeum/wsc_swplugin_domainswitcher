/*
 * This file is part of wsc_swplugin_domainswitcher.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-domain-switcher-list.html.twig';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

// Listenansicht: alle Storefront-Gruppen anzeigen
Component.register('wsc-domain-switcher-list', {
    template,

    inject: ['repositoryFactory'],

    data() {
        return {
            groups: null,
            isLoading: false,
        };
    },

    computed: {
        groupRepository() {
            return this.repositoryFactory.create('wsc_domain_switcher_group');
        },

        columns() {
            return [
                {
                    property: 'name',
                    label: this.$tc('wsc-domain-switcher.list.columnName'),
                    routerLink: 'wsc.domain.switcher.detail',
                },
                {
                    property: 'active',
                    label: this.$tc('wsc-domain-switcher.list.columnActive'),
                },
            ];
        },
    },

    created() {
        this.loadGroups();
    },

    methods: {
        async loadGroups() {
            this.isLoading = true;

            const criteria = new Criteria();
            criteria.addAssociation('salesChannels');

            try {
                this.groups = await this.groupRepository.search(criteria, Shopware.Context.api);
            } finally {
                this.isLoading = false;
            }
        },

        onCreateGroup() {
            this.$router.push({ name: 'wsc.domain.switcher.create' });
        },
    },
});
