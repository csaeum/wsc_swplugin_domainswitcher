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

class Migration1744450000CreateStorefrontGroupTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1744450000;
    }

    public function update(Connection $connection): void
    {
        // Tabelle für Storefront-Gruppen
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `wsc_domain_switcher_group` (
                `id`         BINARY(16)   NOT NULL,
                `name`       VARCHAR(255) NOT NULL,
                `active`     TINYINT(1)   NOT NULL DEFAULT 1,
                `created_at` DATETIME(3)  NOT NULL,
                `updated_at` DATETIME(3)  NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');

        // Mapping-Tabelle: Gruppe ↔ Sales Channel
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `wsc_domain_switcher_group_sales_channel` (
                `storefront_group_id` BINARY(16) NOT NULL,
                `sales_channel_id`    BINARY(16) NOT NULL,
                PRIMARY KEY (`storefront_group_id`, `sales_channel_id`),
                CONSTRAINT `fk.wsc_group_sc.group_id`
                    FOREIGN KEY (`storefront_group_id`)
                    REFERENCES `wsc_domain_switcher_group` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.wsc_group_sc.sc_id`
                    FOREIGN KEY (`sales_channel_id`)
                    REFERENCES `sales_channel` (`id`)
                    ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
    }

    public function updateDestructive(Connection $connection): void
    {
        // Wird beim Deinstallieren aufgerufen (keepUserData = false)
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_domain_switcher_group_sales_channel`');
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_domain_switcher_group`');
    }
}
