<?php
// Batasi pemeriksaan format ke source project dan hindari dependency Composer.
$projectRoot = dirname(__DIR__, 2);
$finder = PhpCsFixer\Finder::create()->append([
    new SplFileInfo($projectRoot . DIRECTORY_SEPARATOR . 'index.php'),
    new SplFileInfo($projectRoot . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Environment.php'),
    new SplFileInfo($projectRoot . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Installer.php'),
    new SplFileInfo($projectRoot . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Cors.php'),
    new SplFileInfo($projectRoot . DIRECTORY_SEPARATOR . 'DB' . DIRECTORY_SEPARATOR . 'migrate_legacy_creation_columns.php'),
]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        'no_trailing_whitespace' => true,
        'no_whitespace_in_blank_line' => true,
    ])
    ->setFinder($finder);
