<?php

declare(strict_types=1);

namespace WorkshopPacket;

final class WorkshopPacketBuilder
{
    private const PAGE_WIDTH = 595.0;
    private const PAGE_HEIGHT = 842.0;
    private const PAGE_MARGIN = 42.0;
    private const COVER_BACKGROUND = [0.95, 0.96, 0.93];
    private const PANEL_BACKGROUND = [0.99, 0.99, 0.97];
    private const PANEL_STROKE = [0.72, 0.72, 0.66];
    private const TEXT_DARK = [0.14, 0.16, 0.18];
    private const TEXT_MUTED = [0.36, 0.38, 0.42];
    private const COVER_ACCENT = [0.18, 0.46, 0.39];
    private const ACCENT_PALETTE = [
        [0.19, 0.43, 0.58],
        [0.55, 0.36, 0.21],
        [0.26, 0.54, 0.34],
        [0.62, 0.42, 0.24],
        [0.49, 0.33, 0.29],
        [0.35, 0.37, 0.58],
    ];

    public function build(array $sessions, string $outputPath, string $sourceLabel): void
    {
        if ($sessions === []) {
            throw new \RuntimeException('The workshop fixture did not contain any session rows.');
        }

        $document = new SimplePdfDocument(self::PAGE_WIDTH, self::PAGE_HEIGHT);
        $document->addPage($this->buildCoverPage($document, $sessions, $sourceLabel));

        $totalPages = count($sessions) + 1;

        foreach ($sessions as $index => $session) {
            $document->addPage($this->buildSessionPage($document, $session, $index, $totalPages, $sourceLabel));
        }

        $document->save($outputPath, 'Community Workshop Facilitator Packet');
    }

    private function buildCoverPage(SimplePdfDocument $document, array $sessions, string $sourceLabel): PdfPage
    {
        $page = $document->createPage();

        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, self::PAGE_HEIGHT, self::COVER_BACKGROUND, self::COVER_BACKGROUND, 0.0);
        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, 185.0, self::COVER_ACCENT, self::COVER_ACCENT, 0.0);

        $page->text(46.0, 56.0, 'Community Operations', 20.0, 'Courier', [0.87, 0.95, 0.94]);
        $page->text(46.0, 92.0, 'Workshop Packet', 31.0, 'Helvetica-Bold', [1.0, 1.0, 1.0]);
        $page->text(
            46.0,
            142.0,
            'Printable facilitator packet generated from a checked-in workshop schedule fixture.',
            13.0,
            'Helvetica',
            [0.92, 0.97, 0.96]
        );

        $statsTop = 240.0;
        $statsWidth = 150.0;
        $statsGap = 20.0;
        $stats = [
            ['Sessions', (string) count($sessions)],
            ['Neighborhoods', (string) count(array_unique(array_map(static fn (WorkshopSession $session): string => $session->neighborhood, $sessions)))],
            ['Facilitators', (string) count(array_unique(array_map(static fn (WorkshopSession $session): string => $session->facilitator, $sessions)))],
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
            'Stable ordering: sessions are sorted by date, start time, neighborhood, and title before pagination.',
            'Each session gets a predictable page so review diffing stays readable across repeated runs.',
            'Long setup and facilitation text is wrapped into fixed-height panels and truncated with an ellipsis when needed.',
            'Optional accessibility notes stay visible with a fallback placeholder instead of disappearing silently.',
            sprintf('Input fixture: %s', $sourceLabel),
            'Output artifact: outputs/sample_workshop_packet.pdf',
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
            'This packet demonstrates local CSV-to-PDF workflow assembly only. Registration sync, volunteer messaging, branded print templates, and vendor handoff remain later integration work.',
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

    private function buildSessionPage(
        SimplePdfDocument $document,
        WorkshopSession $session,
        int $sessionIndex,
        int $totalPages,
        string $sourceLabel
    ): PdfPage {
        $page = $document->createPage();
        $accent = $this->categoryAccentColor($session->neighborhood);

        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, self::PAGE_HEIGHT, [1.0, 1.0, 1.0], [1.0, 1.0, 1.0], 0.0);
        $page->fillRectangle(0.0, 0.0, self::PAGE_WIDTH, 102.0, $accent, $accent, 0.0);

        foreach ($this->wrapText($session->title, 38, 2) as $lineIndex => $line) {
            $page->text(42.0, 36.0 + ($lineIndex * 18.0), $line, 22.0, 'Helvetica-Bold', [1.0, 1.0, 1.0]);
        }

        $page->text(42.0, 84.0, strtoupper($session->sessionCode), 10.0, 'Courier', [0.94, 0.98, 0.98]);
        $page->text(
            220.0,
            84.0,
            sprintf(
                '%s  |  %s  |  %d minutes',
                $session->sessionDate,
                $session->startTime,
                $session->durationMinutes
            ),
            10.0,
            'Courier',
            [0.94, 0.98, 0.98]
        );

        $page->text(
            42.0,
            118.0,
            sprintf(
                'Facilitator: %s  |  Neighborhood: %s  |  Venue: %s',
                $session->facilitator,
                $session->neighborhood,
                $session->venue
            ),
            10.5,
            'Helvetica',
            self::TEXT_MUTED
        );

        $this->drawPanel(
            $page,
            42.0,
            146.0,
            156.0,
            140.0,
            'Session Snapshot',
            [
                sprintf('Code: %s', $session->sessionCode),
                sprintf('Date: %s', $session->sessionDate),
                sprintf('Start: %s', $session->startTime),
                sprintf('Duration: %d minutes', $session->durationMinutes),
                sprintf('Facilitator: %s', $session->facilitator),
                sprintf('Venue: %s', $session->venue),
            ],
            $accent,
            14.0
        );

        $this->drawPanel(
            $page,
            220.0,
            146.0,
            333.0,
            140.0,
            'Materials Checklist',
            $this->wrapText($session->materials, 52, 6),
            $accent,
            14.0
        );

        $this->drawPanel(
            $page,
            42.0,
            306.0,
            511.0,
            152.0,
            'Setup Notes',
            $this->wrapText($session->setupNotes, 84, 7),
            $accent,
            15.0
        );

        $this->drawPanel(
            $page,
            42.0,
            478.0,
            511.0,
            198.0,
            'Facilitation Flow',
            $this->wrapText($session->activityOutline, 84, 10),
            $accent,
            15.0
        );

        $accessibilityNotes = $session->accessibilityNotes
            ?? 'No special accessibility note supplied. Confirm route, seating, and amplification needs during on-site setup.';

        $this->drawPanel(
            $page,
            42.0,
            696.0,
            511.0,
            92.0,
            'Accessibility And Contingency',
            $this->wrapText($accessibilityNotes, 84, 4),
            $accent,
            14.0
        );

        $page->line(42.0, 802.0, 553.0, 802.0, self::PANEL_STROKE, 0.8);
        $page->text(
            42.0,
            812.0,
            sprintf('Source fixture: %s', $sourceLabel),
            9.5,
            'Courier',
            self::TEXT_MUTED
        );
        $page->text(
            418.0,
            812.0,
            sprintf('Packet page %d of %d', $sessionIndex + 2, $totalPages),
            9.5,
            'Courier',
            self::TEXT_MUTED
        );

        return $page;
    }

    private function drawPanel(
        PdfPage $page,
        float $left,
        float $topY,
        float $width,
        float $height,
        string $label,
        array $lines,
        array $accent,
        float $lineHeight
    ): void {
        $page->fillRectangle($left, $topY, $width, $height, self::PANEL_BACKGROUND, self::PANEL_STROKE, 1.0);
        $page->fillRectangle($left, $topY, $width, 28.0, $this->tintColor($accent, 0.80), $this->tintColor($accent, 0.65), 0.6);
        $page->text($left + 14.0, $topY + 8.0, $label, 10.0, 'Courier', self::TEXT_DARK);

        foreach ($lines as $lineIndex => $line) {
            $page->text(
                $left + 14.0,
                $topY + 42.0 + ($lineIndex * $lineHeight),
                $line,
                10.5,
                'Helvetica',
                self::TEXT_DARK
            );
        }
    }

    private function tintColor(array $color, float $mix): array
    {
        return [
            1.0 - ((1.0 - $color[0]) * $mix),
            1.0 - ((1.0 - $color[1]) * $mix),
            1.0 - ((1.0 - $color[2]) * $mix),
        ];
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
