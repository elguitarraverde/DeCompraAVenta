<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([
        __DIR__,
    ])
    ->withPhpVersion(Rector\ValueObject\PhpVersion::PHP_82)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true
    )
    ->withSkip([
        __DIR__ . '/vendor/*',
        __DIR__ . '/node_modules/*',
        __DIR__ . '/releases/*',
        __DIR__ . '/Releases/*',
        __DIR__ . '/var/*',
    ]);
