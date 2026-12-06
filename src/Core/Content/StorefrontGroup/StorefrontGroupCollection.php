<?php declare(strict_types=1);

namespace WSC\WSCPluginSWDomainSwitcher\Core\Content\StorefrontGroup;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<StorefrontGroupEntity>
 */
class StorefrontGroupCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return StorefrontGroupEntity::class;
    }
}
