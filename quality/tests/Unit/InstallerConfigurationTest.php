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

    public function testCreateApiKeyRejectsMissingAdminCredentialsBeforeDatabaseCall(): void
    {
        $pdo = new class ('sqlite::memory:') extends PDO {
        };

        $this->expectException(InvalidArgumentException::class);
        installerCreateApiKey($pdo, [
            'auth_email' => 'not-an-email',
            'auth_password' => '',
        ]);
    }

    public function testCreateApiKeyRejectsShortClientKeyBeforeDatabaseCall(): void
    {
        $pdo = new class ('sqlite::memory:') extends PDO {
        };

        $this->expectException(InvalidArgumentException::class);
        installerCreateApiKey($pdo, [
            'auth_email' => 'admin@example.com',
            'auth_password' => 'secret-admin-password',
            'api_name' => 'SIMRS',
            'api_description' => 'Integrasi SIMRS',
            'client_id' => 'simrs_01',
            'client_key' => 'short',
            'expired_duration' => '24',
            'api_status' => '1',
        ]);
    }
}
