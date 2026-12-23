<?php

declare(strict_types=1);

namespace Twint\Magento\Setup;

use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Twint\Magento\Constant\TwintConstant;

class InstallData implements InstallDataInterface
{
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context)
    {
        $db = $setup->getConnection();

        $values = [
            // common
            TwintConstant::CONFIG_VALIDATED => 0,

            //regular
            'payment/twint_regular/sort_order' => 1,
            TwintConstant::REGULAR_ENABLED => 0,

            // express
            'payment/twint_express/sort_order' => 2,
            TwintConstant::EXPRESS_ENABLED => 0,
            TwintConstant::EXPRESS_SCREENS => implode(',', [
                TwintConstant::SCREEN_PDP,
                TwintConstant::SCREEN_PLP,
                TwintConstant::SCREEN_CART,
                TwintConstant::SCREEN_CART_FLYOUT,
            ]),
            TwintConstant::EXPRESS_SUCCESSFUL_FLOW => TwintConstant::SUCCESSFUL_FLOW_POPUP,
        ];

        $records = [];
        foreach ($values as $key => $value) {
            $records[] = [
                'scope' => 'default',
                'scope_id' => 0,
                'path' => $key,
                'value' => (string) $value,
            ];
        }

        // A shop may already hold some of these rows (copied database, config import): keep the merchant's
        // values and add only what is missing. `path` is part of the unique key, so updating it is a no-op.
        $db->insertOnDuplicate($setup->getTable('core_config_data'), $records, ['path']);
    }
}
