<?php
// Muat dependensi Composer dan variabel environment proyek.
$projectRoot = dirname(__DIR__);
$composerAutoload = $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

if (class_exists(Dotenv\Dotenv::class) && is_file($projectRoot . DIRECTORY_SEPARATOR . '.env')) {
    try {
        Dotenv\Dotenv::createUnsafeImmutable($projectRoot)->safeLoad();
    } catch (Dotenv\Exception\InvalidFileException $exception) {
        // Baca format lokal lama dengan toleransi spasi di sekitar tanda sama dengan.
        $environmentLines = file($projectRoot . DIRECTORY_SEPARATOR . '.env', FILE_IGNORE_NEW_LINES);

        foreach ($environmentLines ?: [] as $line) {
            if (!preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/', $line, $matches)) {
                continue;
            }

            $key = $matches[1];
            $value = trim($matches[2]);
            if ($value === '' || $value[0] === '#') {
                $value = '';
            } elseif (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'"))) {
                $quote = $value[0];
                $value = substr($value, 1, -1);
                if ($quote === '"') {
                    $value = stripcslashes($value);
                }
            }

            if (getenv($key) === false) {
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
                putenv($key . '=' . $value);
            }
        }
    }
}

// Ambil konfigurasi tanpa memberikan nilai rahasia sebagai fallback.
function getProjectEnvironmentValue(string $name, ?string $default = null): ?string
{
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name);

    return $value === false || $value === null ? $default : (string) $value;
}
