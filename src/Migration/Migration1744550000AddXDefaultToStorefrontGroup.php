<?php declare(strict_types=1);

namespace WSC\WSCPluginSWDomainSwitcher\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1744550000AddXDefaultToStorefrontGroup extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1744550000;
    }

    public function update(Connection $connection): void
    {
        // x-default Sales Channel pro Gruppe speichern (nullable, kein FK-Constraint)
        $connection->executeStatement('
            ALTER TABLE `wsc_domain_switcher_group`
            ADD COLUMN `x_default_sales_channel_id` BINARY(16) NULL DEFAULT NULL AFTER `active`
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
