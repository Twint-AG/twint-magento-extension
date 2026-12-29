<?php

declare(strict_types=1);

namespace Twint\Magento\Setup;

use Magento\Framework\Setup\SchemaSetupInterface;

class PairingTrigger
{
    /**
     * Name used before the trigger name followed db/table_prefix.
     */
    private const LEGACY_NAME = 'before_update_twint_pairing';

    /**
     * Trigger names are unique per database, so the name follows the prefixed table.
     * Without a prefix it equals LEGACY_NAME. Lower case, as Trigger::setName() stores it.
     */
    public static function name(SchemaSetupInterface $setup): string
    {
        return strtolower('before_update_' . $setup->getTable('twint_pairing'));
    }

    public static function dropCurrent(SchemaSetupInterface $setup): void
    {
        self::dropFromOwnTable($setup, self::name($setup));
    }

    /**
     * For a shop whose trigger was created before the rename. Call it after the new trigger exists,
     * so that a failing CREATE TRIGGER does not leave the table without one.
     */
    public static function dropLegacy(SchemaSetupInterface $setup): void
    {
        if (self::name($setup) === self::LEGACY_NAME) {
            return;
        }

        self::dropFromOwnTable($setup, self::LEGACY_NAME);
    }

    /**
     * A trigger of that name on another table belongs to another shop sharing the database and is left alone.
     */
    private static function dropFromOwnTable(SchemaSetupInterface $setup, string $name): void
    {
        $db = $setup->getConnection();

        $found = $db->fetchCol(
            'SELECT TRIGGER_NAME FROM information_schema.TRIGGERS'
            . ' WHERE TRIGGER_SCHEMA = DATABASE() AND EVENT_OBJECT_TABLE = :table AND TRIGGER_NAME = :name',
            [
                'table' => $setup->getTable('twint_pairing'),
                'name' => $name,
            ]
        );

        foreach ($found as $trigger) {
            $db->dropTrigger($trigger);
        }
    }
}
