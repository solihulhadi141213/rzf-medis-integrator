<?php
use PHPUnit\Framework\TestCase;

final class InstallerConfigurationTest extends TestCase
{
    public function testInstallerRequiresDatabaseAndRateLimitSettings(): void
    {
        $requiredKeys = installerRequiredEnvironmentKeys();

        self::assertContains('DB_PORT', $requiredKeys);
        self::assertContains('DB_NAME', $requiredKeys);
        self::assertContains('RATE_LIMIT_MAX_HIT', $requiredKeys);
        self::assertContains('RATE_LIMIT_WINDOW', $requiredKeys);
    }
}
