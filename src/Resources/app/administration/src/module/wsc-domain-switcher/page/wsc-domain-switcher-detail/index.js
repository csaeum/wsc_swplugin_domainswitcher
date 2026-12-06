/*
 * This file is part of wsc_swplugin_domainswitcher.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

import template from './wsc-domain-switcher-detail.html.twig';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

// Detailansicht: Storefront-Gruppe anlegen oder bearbeiten
Component.register('wsc-domain-switcher-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    props: {
        groupId: {
            type: String,
            required: false,
            default: null,
        },
    },

    data() {
        return {
            group: null,
            isLoading: false,
            isSaveSuccessful: false,
        };
    },

    computed: {
        groupRepository() {
            return this.repositoryFactory.create('wsc_domain_switcher_group');
        },

        // Optionen für das x-default-Dropdown: nur die bereits zugeordneten SCs der Gruppe
        xDefaultOptions() {
            if (!this.group || !this.group.salesChannels) {
                return [];
            }
            return this.group.salesChannels.map(sc => ({ id: sc.id, name: sc.name }));
        },

        salesChannelCriteria() {
            // Nur Storefront-Sales-Channels anzeigen (Typ-ID: 8a243080f92e4c719546314b577cf82b)
            const criteria = new Criteria();
            criteria.addFilter(
                Criteria.equals('typeId', '8a243080f92e4c719546314b577cf82b')
            );
            return criteria;
        },

        pageTitle() {
            if (this.groupId) {
                return this.$tc('wsc-domain-switcher.detail.titleEdit');
            }
            return this.$tc('wsc-domain-switcher.detail.titleCreate');
        },
    },

    created() {
        this.loadGroup();
    },

    methods: {
        async loadGroup() {
            this.isLoading = true;

            try {
                if (this.groupId) {
                    const criteria = new Criteria();
                    criteria.addAssociation('salesChannels');
                    this.group = await this.groupRepository.get(this.groupId, Shopware.Context.api, criteria);
                } else {
                    // Neue Gruppe vorbereiten
                    this.group = this.groupRepository.create(Shopware.Context.api);
                    this.group.active = true;
                    // salesChannels muss als leere EntityCollection initialisiert sein,
                    // damit sw-entity-multi-select korrekt funktioniert
                    this.group.salesChannels = new Shopware.Data.EntityCollection(
                        '/sales-channel',
                        'sales_channel',
                        Shopware.Context.api
                    );
                }
            } finally {
                this.isLoading = false;
            }
        },

        async onSave() {
            this.isLoading = true;
            this.isSaveSuccessful = false;

            try {
                await this.groupRepository.save(this.group, Shopware.Context.api);
                this.isSaveSuccessful = true;
                this.createNotificationSuccess({
                    message: this.$tc('wsc-domain-switcher.notification.saveSuccess'),
                });

                // Nach Neuanlage zur Liste navigieren
                if (!this.groupId) {
                    this.$router.push({ name: 'wsc.domain.switcher.list' });
                }
            } catch (error) {
                this.createNotificationError({
                    message: this.$tc('wsc-domain-switcher.notification.saveError'),
                });
            } finally {
                this.isLoading = false;
            }
        },

        onCancel() {
            this.$router.push({ name: 'wsc.domain.switcher.list' });
        },
    },
});
