<?php declare(strict_types=1);

namespace WSC\WSCPluginSWDomainSwitcher\Core\Content\StorefrontGroup;

use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\Framework\DataAbstractionLayer\MappingEntityDefinition;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

class StorefrontGroupSalesChannelDefinition extends MappingEntityDefinition
{
    public const ENTITY_NAME = 'wsc_domain_switcher_group_sales_channel';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new FkField('storefront_group_id', 'storefrontGroupId', StorefrontGroupDefinition::class))
                ->addFlags(new PrimaryKey(), new Required()),

            (new FkField('sales_channel_id', 'salesChannelId', SalesChannelDefinition::class))
                ->addFlags(new PrimaryKey(), new Required()),

            new ManyToOneAssociationField(
                'storefrontGroup',
                'storefront_group_id',
                StorefrontGroupDefinition::class
            ),

            new ManyToOneAssociationField(
                'salesChannel',
                'sales_channel_id',
                SalesChannelDefinition::class
            ),
        ]);
    }
}
