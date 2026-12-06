<?php declare(strict_types=1);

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

        /** @var Connection $connection */
        $connection = $this->container->get(Connection::class);

        // Mapping-Tabelle zuerst löschen (wegen Foreign Key auf group-Tabelle)
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_domain_switcher_group_sales_channel`');
        $connection->executeStatement('DROP TABLE IF EXISTS `wsc_domain_switcher_group`');

        // Plugin-Konfiguration aus system_config entfernen
        $connection->executeStatement(
            "DELETE FROM `system_config` WHERE `configuration_key` LIKE :prefix",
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
