<?php

declare(strict_types=1);

spl_autoload_register(static function (string $className): void {
    $prefix = 'WorkshopPacket\\';

    if (!str_starts_with($className, $prefix)) {
        return;
    }

    $relativePath = substr($className, strlen($prefix));
    $filePath = __DIR__ . '/' . str_replace('\\', '/', $relativePath) . '.php';

    if (is_file($filePath)) {
        require $filePath;
    }
});
