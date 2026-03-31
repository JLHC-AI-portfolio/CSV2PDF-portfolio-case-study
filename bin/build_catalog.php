#!/usr/bin/env php
<?php

declare(strict_types=1);

use ClubCatalog\CatalogBuilder;
use ClubCatalog\CatalogFixtureLoader;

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
        "Usage: php bin/build_catalog.php [input.csv] [output.pdf]\n" .
        "Defaults:\n" .
        "  input  fixtures/board_games_catalog.csv\n" .
        "  output output/board-game-club-catalog.pdf\n"
    );
    exit(0);
}

$inputPath = $argv[1] ?? (__DIR__ . '/../fixtures/board_games_catalog.csv');
$outputPath = $argv[2] ?? (__DIR__ . '/../output/board-game-club-catalog.pdf');

try {
    $entries = CatalogFixtureLoader::load($inputPath);
    $builder = new CatalogBuilder();
    $builder->build($entries, $outputPath, basename($inputPath));

    fwrite(
        STDOUT,
        sprintf(
            "Catalog generated from %s and written to %s\n",
            $inputPath,
            $outputPath
        )
    );
} catch (Throwable $exception) {
    fwrite(STDERR, sprintf("Catalog build failed: %s\n", $exception->getMessage()));
    exit(1);
}
