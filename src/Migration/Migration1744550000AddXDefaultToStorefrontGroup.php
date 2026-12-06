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
