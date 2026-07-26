<?php

declare(strict_types=1);

/**
 * DatabaseTestHelper
 *
 * Injects a test PDO instance into the Database singleton so that
 * Auth (and other models) transparently use the test database without
 * any code changes to the production Database class.
 *
 * Usage:
 *   DatabaseTestHelper::overrideInstance($testPdo);
 */
class DatabaseTestHelper
{
    /**
     * Overwrite the private static $instance on the Database class
     * via Reflection so tests point to barangay_test instead of barangay_db.
     */
    public static function overrideInstance(PDO $pdo): void
    {
        $ref  = new ReflectionClass(Database::class);
        $prop = $ref->getProperty('instance');
        $prop->setAccessible(true);
        $prop->setValue(null, $pdo);
    }

    /**
     * Reset the singleton so the next Database::connect() call
     * re-reads the class-level credentials (useful in tearDownAfterClass).
     */
    public static function resetInstance(): void
    {
        $ref  = new ReflectionClass(Database::class);
        $prop = $ref->getProperty('instance');
        $prop->setAccessible(true);
        $prop->setValue(null, null);
    }
}
