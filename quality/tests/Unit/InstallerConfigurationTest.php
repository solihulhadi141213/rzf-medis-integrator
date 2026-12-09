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

    public function testCreateApiKeyRejectsMissingApiNameBeforeDatabaseCall(): void
    {
        $pdo = new class ('sqlite::memory:') extends PDO {
        };

        $this->expectException(InvalidArgumentException::class);
        installerCreateApiKey($pdo, [
            'api_name' => '',
            'api_description' => 'Integrasi SIMRS',
            'expired_duration' => '24',
        ]);
    }

    public function testCreateApiKeyRejectsInvalidExpirationBeforeDatabaseCall(): void
    {
        $pdo = new class ('sqlite::memory:') extends PDO {
        };

        $this->expectException(InvalidArgumentException::class);
        installerCreateApiKey($pdo, [
            'api_name' => 'SIMRS',
            'api_description' => 'Integrasi SIMRS',
            'expired_duration' => '0',
        ]);
    }
}
