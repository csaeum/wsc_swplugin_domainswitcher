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

namespace WSC\WSCPluginSWDomainSwitcher\Core\Content\StorefrontGroup;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

class StorefrontGroupDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'wsc_domain_switcher_group';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return StorefrontGroupEntity::class;
    }

    public function getCollectionClass(): string
    {
        return StorefrontGroupCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),
            (new StringField('name', 'name'))->addFlags(new Required()),
            new BoolField('active', 'active'),
            // Welcher SC soll als x-default im hreflang-Tag erscheinen (optional)
            new FkField('x_default_sales_channel_id', 'xDefaultSalesChannelId', SalesChannelDefinition::class),

            // Zuordnung zu Sales Channels (Many-to-Many)
            new ManyToManyAssociationField(
                'salesChannels',
                SalesChannelDefinition::class,
                StorefrontGroupSalesChannelDefinition::class,
                'storefront_group_id',
                'sales_channel_id'
            ),
        ]);
    }
}
