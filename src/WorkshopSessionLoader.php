<?php

declare(strict_types=1);

namespace WorkshopPacket;

use DateTimeImmutable;
use RuntimeException;

final class WorkshopSessionLoader
{
    private const REQUIRED_HEADERS = [
        'session_code',
        'title',
        'session_date',
        'start_time',
        'duration_minutes',
        'facilitator',
        'neighborhood',
        'venue',
        'materials',
        'setup_notes',
        'activity_outline',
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

        $headerRow = fgetcsv($handle, 0, ',', '"', '\\');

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

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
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

            $sessionCode = self::requiredValue($record, 'session_code', $lineNumber);

            $entries[] = new WorkshopSession(
                self::validatedSessionCode($sessionCode, $lineNumber),
                self::requiredValue($record, 'title', $lineNumber),
                self::validatedDate(self::requiredValue($record, 'session_date', $lineNumber), $lineNumber),
                self::validatedTime(self::requiredValue($record, 'start_time', $lineNumber), $lineNumber),
                self::validatedDuration(self::requiredValue($record, 'duration_minutes', $lineNumber), $lineNumber),
                self::requiredValue($record, 'facilitator', $lineNumber),
                self::requiredValue($record, 'neighborhood', $lineNumber),
                self::requiredValue($record, 'venue', $lineNumber),
                self::requiredValue($record, 'materials', $lineNumber),
                self::requiredValue($record, 'setup_notes', $lineNumber),
                self::requiredValue($record, 'activity_outline', $lineNumber),
                self::nullableValue($record, 'accessibility_notes')
            );
        }

        fclose($handle);

        usort(
            $entries,
            static fn (WorkshopSession $left, WorkshopSession $right): int => [$left->sessionDate, $left->startTime, $left->neighborhood, $left->title] <=> [$right->sessionDate, $right->startTime, $right->neighborhood, $right->title]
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

    private static function nullableValue(array $record, string $key): ?string
    {
        $value = self::normalizeWhitespace((string) ($record[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    private static function validatedSessionCode(string $value, int $lineNumber): string
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            throw new RuntimeException(
                sprintf(
                    'Row %d has an invalid "session_code". Use lowercase letters, digits, and hyphens only.',
                    $lineNumber
                )
            );
        }

        return $value;
    }

    private static function validatedDate(string $value, int $lineNumber): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new RuntimeException(
                sprintf('Row %d has an invalid "session_date". Expected YYYY-MM-DD.', $lineNumber)
            );
        }

        return $value;
    }

    private static function validatedTime(string $value, int $lineNumber): string
    {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value)) {
            throw new RuntimeException(
                sprintf('Row %d has an invalid "start_time". Expected HH:MM in 24-hour time.', $lineNumber)
            );
        }

        return $value;
    }

    private static function validatedDuration(string $value, int $lineNumber): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new RuntimeException(
                sprintf('Row %d has an invalid "duration_minutes". Expected a positive integer.', $lineNumber)
            );
        }

        return (int) $value;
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
