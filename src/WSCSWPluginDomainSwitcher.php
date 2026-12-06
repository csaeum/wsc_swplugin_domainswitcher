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

namespace WSC\WSCPluginSWDomainSwitcher;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\DeactivateContext;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\Framework\Plugin\Context\UpdateContext;

class WSCSWPluginDomainSwitcher extends Plugin
{
    /**
     * Stellt sicher, dass die Plugin-Templates nach dem aktiven Theme geladen werden.
     * Dadurch gewinnen die Plugin-Blöcke gegenüber gleichnamigen Theme-Blöcken –
     * der Theme-Inhalt bleibt über {{ parent() }} erhalten.
     */
    public function getTemplatePriority(): int
    {
        return 500;
    }

    public function install(InstallContext $installContext): void
    {
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container?->get(Connection::class);
        if (!$connection instanceof Connection) {
            throw new \RuntimeException('The database connection is not available.');
        }

        // Mapping-Tabelle zuerst löschen (wegen Foreign Key auf group-Tabelle)
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_domain_switcher_group_sales_channel`');
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_domain_switcher_group`');

        // Plugin-Konfiguration aus system_config entfernen
        $connection->executeStatement(
            'DELETE FROM `system_config` WHERE `configuration_key` LIKE :prefix',
            ['prefix' => 'WSCSWPluginDomainSwitcher.%']
        );
    }

    public function activate(\Shopware\Core\Framework\Plugin\Context\ActivateContext $activateContext): void
    {
    }

    public function deactivate(DeactivateContext $deactivateContext): void
    {
    }

    public function update(UpdateContext $updateContext): void
    {
    }
}
