<?php

declare(strict_types=1);

namespace Twint\Magento\Setup;

use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UninstallInterface;

class Uninstall implements UninstallInterface
{
    public function uninstall(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $db = $setup->getConnection();
        $table = $setup->getTable('core_config_data');

        $db->query("DELETE FROM {$table} WHERE `path` LIKE 'twint\/%' OR `path` LIKE 'payment\/twint%';");

        PairingTrigger::dropCurrent($setup);
        PairingTrigger::dropLegacy($setup);
    }
}
