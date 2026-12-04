<?php
// Periksa sintaks seluruh file PHP proyek tanpa memasukkan vendor ke pemindaian.
$projectRoot = dirname(__DIR__);
$excludedDirectories = ['.git', 'vendor', 'Logs', 'Log', 'Storage'];
$directoryIterator = new RecursiveDirectoryIterator($projectRoot, FilesystemIterator::SKIP_DOTS);
$filter = new RecursiveCallbackFilterIterator(
    $directoryIterator,
    static function (SplFileInfo $item) use ($excludedDirectories): bool {
        return !$item->isDir() || !in_array($item->getFilename(), $excludedDirectories, true);
    }
);

$iterator = new RecursiveIteratorIterator($filter);
$phpFiles = [];

foreach ($iterator as $file) {
    if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
        $phpFiles[] = $file->getPathname();
    }
}

$failures = 0;
foreach ($phpFiles as $phpFile) {
    $command = [PHP_BINARY, '-l', $phpFile];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

    if (!is_resource($process)) {
        fwrite(STDERR, "Unable to start PHP syntax check for {$phpFile}.\n");
        $failures++;
        continue;
    }

    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        fwrite(STDERR, $output);
        $failures++;
    }
}

fwrite($failures === 0 ? STDOUT : STDERR, sprintf("Checked %d PHP files; %d syntax errors.\n", count($phpFiles), $failures));
exit($failures === 0 ? 0 : 1);
