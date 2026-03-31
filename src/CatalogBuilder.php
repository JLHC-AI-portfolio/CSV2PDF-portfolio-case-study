<?php

declare(strict_types=1);

namespace ClubCatalog;

final class CatalogBuilder
{
    private const PAGE_WIDTH = 595.0;
    private const PAGE_HEIGHT = 842.0;
    private const PAGE_MARGIN = 42.0;
    private const CARD_GAP = 18.0;
    private const CARDS_PER_PAGE = 3;
    private const COVER_BACKGROUND = [0.96, 0.95, 0.92];
    private const PANEL_BACKGROUND = [0.99, 0.98, 0.97];
    private const PANEL_STROKE = [0.72, 0.65, 0.58];
    private const TEXT_DARK = [0.14, 0.16, 0.18];
    private const TEXT_MUTED = [0.36, 0.38, 0.42];
    private const COVER_ACCENT = [0.17, 0.42, 0.43];
    private const ACCENT_PALETTE = [
        [0.21, 0.47, 0.63],
        [0.48, 0.36, 0.21],
        [0.26, 0.54, 0.34],
        [0.62, 0.41, 0.24],
        [0.56, 0.29, 0.33],
        [0.36, 0.34, 0.57],
    ];

    public function build(array $entries, string $outputPath, string $sourceLabel): void
    {
        if ($entries === []) {
            throw new \RuntimeException('The catalog fixture did not contain any entries.');
        }

        $document = new SimplePdfDocument(self::PAGE_WIDTH, self::PAGE_HEIGHT);
        $document->addPage($this->buildCoverPage($document, $entries, $sourceLabel));

        $chunks = array_chunk($entries, self::CARDS_PER_PAGE);
        $totalPages = count($chunks) + 1;

        foreach ($chunks as $chunkIndex => $chunk) {
            $document->addPage($this->buildCatalogPage($document, $chunk, $chunkIndex, $totalPages));
        }

        $document->save($outputPath, 'Board Game Club Lending Catalog');
    }

    private function buildCoverPage(SimplePdfDocument $document, array $entries, string $sourceLabel): PdfPage
    {
        $page = $document->createPage();

        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, self::PAGE_HEIGHT, self::COVER_BACKGROUND, self::COVER_BACKGROUND, 0.0);
        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, 185.0, self::COVER_ACCENT, self::COVER_ACCENT, 0.0);

        $page->text(46.0, 56.0, 'Board Game Club', 20.0, 'Courier', [0.87, 0.95, 0.94]);
        $page->text(46.0, 92.0, 'Lending Catalog', 31.0, 'Helvetica-Bold', [1.0, 1.0, 1.0]);
        $page->text(
            46.0,
            142.0,
            'Printable fixture-to-PDF workflow for event hosts, new members, and lending volunteers.',
            13.0,
            'Helvetica',
            [0.92, 0.97, 0.96]
        );

        $statsTop = 240.0;
        $statsWidth = 150.0;
        $statsGap = 20.0;
        $stats = [
            ['Titles', (string) count($entries)],
            ['Categories', (string) count(array_unique(array_map(static fn (CatalogEntry $entry): string => $entry->category, $entries)))],
            ['Shelf Zones', (string) count(array_unique(array_map(static fn (CatalogEntry $entry): string => $entry->shelfZone, $entries)))],
        ];

        foreach ($stats as $index => [$label, $value]) {
            $left = self::PAGE_MARGIN + (($statsWidth + $statsGap) * $index);
            $page->fillRectangle($left, $statsTop, $statsWidth, 92.0, self::PANEL_BACKGROUND, self::PANEL_STROKE, 1.0);
            $page->text($left + 18.0, $statsTop + 16.0, $label, 11.0, 'Courier', self::TEXT_MUTED);
            $page->text($left + 18.0, $statsTop + 42.0, $value, 28.0, 'Helvetica-Bold', self::TEXT_DARK);
        }

        $notesTop = 372.0;
        $page->text(46.0, $notesTop, 'Review Notes', 19.0, 'Helvetica-Bold', self::TEXT_DARK);

        $notes = [
            'Stable ordering: entries are sorted by category and then title before pagination.',
            'Fixed-height cards keep page diffs readable and avoid cascading reflow when one summary changes.',
            'Descriptions wrap to six lines, then truncate with an ellipsis to preserve print rhythm.',
            'Optional image references stay visible as placement notes rather than silently disappearing.',
            sprintf('Input fixture: %s', $sourceLabel),
            'Output artifact: output/board-game-club-catalog.pdf',
        ];

        $noteY = $notesTop + 38.0;

        foreach ($notes as $note) {
            $noteLines = $this->wrapText($note, 72, 2);
            $page->fillRectangle(48.0, $noteY + 3.0, 8.0, 8.0, self::COVER_ACCENT, self::COVER_ACCENT, 0.0);

            foreach ($noteLines as $lineIndex => $line) {
                $page->text(68.0, $noteY + ($lineIndex * 14.0), $line, 11.0, 'Helvetica', self::TEXT_DARK);
            }

            $noteY += (count($noteLines) * 14.0) + 10.0;
        }

        $page->line(46.0, 620.0, 549.0, 620.0, self::PANEL_STROKE, 1.0);
        $page->text(46.0, 642.0, 'Scope boundary', 15.0, 'Helvetica-Bold', self::TEXT_DARK);
        $scopeLines = $this->wrapText(
            'This case study demonstrates the catalog-generation path only. Image embedding, branded art direction, inventory sync, and print-vendor packaging remain later integration work.',
            82,
            3
        );

        foreach ($scopeLines as $lineIndex => $line) {
            $page->text(
                46.0,
                670.0 + ($lineIndex * 16.0),
                $line,
                11.0,
                'Helvetica',
                self::TEXT_MUTED
            );
        }

        return $page;
    }

    private function buildCatalogPage(SimplePdfDocument $document, array $entries, int $chunkIndex, int $totalPages): PdfPage
    {
        $page = $document->createPage();
        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, self::PAGE_HEIGHT, [1.0, 1.0, 1.0], [1.0, 1.0, 1.0], 0.0);

        $page->text(42.0, 30.0, 'Board Game Club Lending Catalog', 17.0, 'Helvetica-Bold', self::TEXT_DARK);
        $page->text(
            42.0,
            54.0,
            sprintf('Catalog page %d of %d', $chunkIndex + 2, $totalPages),
            10.5,
            'Courier',
            self::TEXT_MUTED
        );
        $page->line(42.0, 76.0, 553.0, 76.0, self::PANEL_STROKE, 1.0);

        $usableHeight = self::PAGE_HEIGHT - 116.0 - 44.0;
        $cardHeight = ($usableHeight - (self::CARD_GAP * (self::CARDS_PER_PAGE - 1))) / self::CARDS_PER_PAGE;
        $top = 98.0;

        foreach ($entries as $entryIndex => $entry) {
            $cardTop = $top + ($entryIndex * ($cardHeight + self::CARD_GAP));
            $this->drawCard($page, $entry, $cardTop, $cardHeight);
        }

        return $page;
    }

    private function drawCard(PdfPage $page, CatalogEntry $entry, float $topY, float $cardHeight): void
    {
        $left = self::PAGE_MARGIN;
        $width = self::PAGE_WIDTH - (self::PAGE_MARGIN * 2);
        $accent = $this->categoryAccentColor($entry->category);

        $page->fillRectangle($left, $topY, $width, $cardHeight, self::PANEL_BACKGROUND, self::PANEL_STROKE, 1.0);
        $page->fillRectangle($left, $topY, $width, 42.0, $accent, $accent, 0.0);

        $titleLines = $this->wrapText($entry->title, 32, 2);
        foreach ($titleLines as $lineIndex => $line) {
            $page->text($left + 18.0, $topY + 10.0 + ($lineIndex * 16.0), $line, 15.0, 'Helvetica-Bold', [1.0, 1.0, 1.0]);
        }

        $page->text($left + 394.0, $topY + 13.0, strtoupper($entry->category), 10.0, 'Courier', [0.95, 0.98, 0.99]);

        $metadataTop = $topY + 58.0;
        $metadataLines = [
            sprintf('Players: %s', $entry->playerCount),
            sprintf('Age: %s', $entry->ageGuidance),
            sprintf('Play time: %s', $entry->playTime),
            sprintf('Shelf zone: %s', $entry->shelfZone),
        ];

        foreach ($metadataLines as $lineIndex => $line) {
            $page->text($left + 18.0, $metadataTop + ($lineIndex * 16.0), $line, 10.5, 'Courier', self::TEXT_MUTED);
        }

        $descriptionTop = $topY + 136.0;
        $page->text($left + 18.0, $descriptionTop, 'Club note', 10.0, 'Helvetica-Bold', self::TEXT_DARK);

        $descriptionLines = $this->wrapText($entry->shortDescription, 76, 6);

        foreach ($descriptionLines as $lineIndex => $line) {
            $page->text($left + 18.0, $descriptionTop + 18.0 + ($lineIndex * 15.0), $line, 10.5, 'Helvetica', self::TEXT_DARK);
        }

        $imageLine = sprintf('Image slot: %s', $entry->imageReference ?? 'pending');
        $page->line($left + 18.0, $topY + $cardHeight - 42.0, $left + $width - 18.0, $topY + $cardHeight - 42.0, self::PANEL_STROKE, 0.8);
        $page->text($left + 18.0, $topY + $cardHeight - 30.0, $imageLine, 10.0, 'Courier', self::TEXT_MUTED);
    }

    private function categoryAccentColor(string $category): array
    {
        $paletteIndex = abs(crc32($category)) % count(self::ACCENT_PALETTE);

        return self::ACCENT_PALETTE[$paletteIndex];
    }

    private function wrapText(string $text, int $maxCharacters, int $maxLines): array
    {
        $normalized = trim((string) preg_replace('/\s+/', ' ', $text));

        if ($normalized === '') {
            return [];
        }

        $words = explode(' ', $normalized);
        $lines = [];
        $currentLine = '';

        foreach ($words as $word) {
            if ($currentLine === '') {
                $currentLine = $word;
                continue;
            }

            $candidate = $currentLine . ' ' . $word;

            if (strlen($candidate) <= $maxCharacters) {
                $currentLine = $candidate;
                continue;
            }

            $lines[] = $currentLine;
            $currentLine = $word;
        }

        if ($currentLine !== '') {
            $lines[] = $currentLine;
        }

        if (count($lines) <= $maxLines) {
            return $lines;
        }

        $lines = array_slice($lines, 0, $maxLines);
        $lastLine = $lines[$maxLines - 1];
        $trimmed = rtrim(substr($lastLine, 0, max($maxCharacters - 3, 1)), " .,;-");
        $lines[$maxLines - 1] = $trimmed . '...';

        return $lines;
    }
}
