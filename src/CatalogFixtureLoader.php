<?php

declare(strict_types=1);

namespace ClubCatalog;

use RuntimeException;

final class CatalogFixtureLoader
{
    private const REQUIRED_HEADERS = [
        'title',
        'category',
        'player_count',
        'age_guidance',
        'play_time',
        'short_description',
    ];

    public static function load(string $csvPath): array
    {
        if (!is_file($csvPath)) {
            throw new RuntimeException(sprintf('Input fixture not found: %s', $csvPath));
        }

        $handle = fopen($csvPath, 'rb');

        if ($handle === false) {
            throw new RuntimeException(sprintf('Unable to open input fixture: %s', $csvPath));
        }

        $headerRow = fgetcsv($handle);

        if ($headerRow === false) {
            fclose($handle);
            throw new RuntimeException('The CSV fixture is empty.');
        }

        $headers = array_map(
            static fn (?string $value): string => trim((string) $value),
            $headerRow
        );

        self::assertHeaders($headers);

        $entries = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;

            if (self::isBlankRow($row)) {
                continue;
            }

            $row = array_slice(array_pad($row, count($headers), ''), 0, count($headers));
            $record = array_combine($headers, $row);

            if ($record === false) {
                fclose($handle);
                throw new RuntimeException(sprintf('Unable to parse CSV row %d.', $lineNumber));
            }

            $entries[] = new CatalogEntry(
                self::requiredValue($record, 'title', $lineNumber),
                self::optionalValue($record, 'category', 'General play'),
                self::optionalValue($record, 'player_count', 'Player count not listed'),
                self::optionalValue($record, 'age_guidance', 'Age guidance not listed'),
                self::optionalValue($record, 'play_time', 'Play time not listed'),
                self::requiredValue($record, 'short_description', $lineNumber),
                self::nullableValue($record, 'image_ref'),
                self::optionalValue($record, 'shelf_zone', 'Club shelf to be assigned')
            );
        }

        fclose($handle);

        usort(
            $entries,
            static fn (CatalogEntry $left, CatalogEntry $right): int => [$left->category, $left->title] <=> [$right->category, $right->title]
        );

        return $entries;
    }

    private static function assertHeaders(array $headers): void
    {
        $missingHeaders = array_values(array_diff(self::REQUIRED_HEADERS, $headers));

        if ($missingHeaders !== []) {
            throw new RuntimeException(
                sprintf(
                    'The CSV fixture is missing required headers: %s',
                    implode(', ', $missingHeaders)
                )
            );
        }
    }

    private static function requiredValue(array $record, string $key, int $lineNumber): string
    {
        $value = self::normalizeWhitespace((string) ($record[$key] ?? ''));

        if ($value === '') {
            throw new RuntimeException(
                sprintf('Row %d is missing the required "%s" value.', $lineNumber, $key)
            );
        }

        return $value;
    }

    private static function optionalValue(array $record, string $key, string $fallback): string
    {
        $value = self::normalizeWhitespace((string) ($record[$key] ?? ''));

        return $value === '' ? $fallback : $value;
    }

    private static function nullableValue(array $record, string $key): ?string
    {
        $value = self::normalizeWhitespace((string) ($record[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    private static function normalizeWhitespace(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }

    private static function isBlankRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
