#!/usr/bin/env php
<?php

declare(strict_types=1);

use WorkshopPacket\WorkshopPacketBuilder;
use WorkshopPacket\WorkshopSessionLoader;

$autoloadCandidates = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../src/bootstrap.php',
];

foreach ($autoloadCandidates as $autoloadPath) {
    if (is_file($autoloadPath)) {
        require $autoloadPath;
        break;
    }
}

if (in_array('--help', $argv, true) || in_array('-h', $argv, true)) {
    fwrite(
        STDOUT,
        "Usage: php bin/build_packet.php [input.csv] [output.pdf]\n" .
        "Defaults:\n" .
        "  input  fixtures/workshop_sessions.csv\n" .
        "  output outputs/sample_workshop_packet.pdf\n"
    );
    exit(0);
}

$inputPath = $argv[1] ?? (__DIR__ . '/../fixtures/workshop_sessions.csv');
$outputPath = $argv[2] ?? (__DIR__ . '/../outputs/sample_workshop_packet.pdf');

try {
    $sessions = WorkshopSessionLoader::load($inputPath);
    $builder = new WorkshopPacketBuilder();
    $builder->build($sessions, $outputPath, basename($inputPath));

    fwrite(
        STDOUT,
        sprintf(
            "Workshop packet generated from %s and written to %s\n",
            $inputPath,
            $outputPath
        )
    );
} catch (Throwable $exception) {
    fwrite(STDERR, sprintf("Workshop packet build failed: %s\n", $exception->getMessage()));
    exit(1);
}
