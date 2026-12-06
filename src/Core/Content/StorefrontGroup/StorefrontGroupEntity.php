<?php declare(strict_types=1);

namespace WSC\WSCPluginSWDomainSwitcher\Core\Content\StorefrontGroup;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\SalesChannel\SalesChannelCollection;

class StorefrontGroupEntity extends Entity
{
    use EntityIdTrait;

    protected string $name;

    protected bool $active;

    protected ?string $xDefaultSalesChannelId = null;

    protected ?SalesChannelCollection $salesChannels = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getXDefaultSalesChannelId(): ?string
    {
        return $this->xDefaultSalesChannelId;
    }

    public function setXDefaultSalesChannelId(?string $xDefaultSalesChannelId): void
    {
        $this->xDefaultSalesChannelId = $xDefaultSalesChannelId;
    }

    public function getSalesChannels(): ?SalesChannelCollection
    {
        return $this->salesChannels;
    }

    public function setSalesChannels(SalesChannelCollection $salesChannels): void
    {
        $this->salesChannels = $salesChannels;
    }
}
