<?php

declare(strict_types=1);

namespace ClubCatalog;

final class SimplePdfDocument
{
    private array $pages = [];

    public function __construct(
        private float $width = 595.0,
        private float $height = 842.0
    ) {
    }

    public function createPage(): PdfPage
    {
        return new PdfPage($this->width, $this->height);
    }

    public function addPage(PdfPage $page): void
    {
        $this->pages[] = $page;
    }

    public function save(string $outputPath, string $title = 'Board Game Club Catalog'): void
    {
        if ($this->pages === []) {
            throw new \RuntimeException('Cannot build a PDF with zero pages.');
        }

        $directory = dirname($outputPath);

        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Unable to create output directory: %s', $directory));
        }

        $pageObjectIds = [];
        $contentObjectIds = [];
        $nextObjectId = 6;

        foreach ($this->pages as $_page) {
            $pageObjectIds[] = $nextObjectId++;
            $contentObjectIds[] = $nextObjectId++;
        }

        $infoObjectId = $nextObjectId++;
        $objects = [];

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = sprintf(
            '<< /Type /Pages /Count %d /Kids [%s] >>',
            count($this->pages),
            implode(
                ' ',
                array_map(
                    static fn (int $objectId): string => sprintf('%d 0 R', $objectId),
                    $pageObjectIds
                )
            )
        );
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';

        foreach ($this->pages as $index => $page) {
            $content = $page->render();
            $pageObjectId = $pageObjectIds[$index];
            $contentObjectId = $contentObjectIds[$index];

            $objects[$pageObjectId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                $this->formatNumber($page->getWidth()),
                $this->formatNumber($page->getHeight()),
                $contentObjectId
            );
            $objects[$contentObjectId] = sprintf(
                "<< /Length %d >>\nstream\n%sendstream",
                strlen($content),
                $content
            );
        }

        $objects[$infoObjectId] = sprintf(
            '<< /Title (%s) /Producer (%s) >>',
            $this->escapeText($title),
            $this->escapeText('Pure PHP case-study catalog builder')
        );

        ksort($objects);

        $pdf = "%PDF-1.4\n%CaseStudyCatalog\n";
        $offsets = [];

        foreach ($objects as $objectId => $objectBody) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $objectId, $objectBody);
        }

        $startXref = strlen($pdf);
        $objectCount = count($objects);

        $pdf .= sprintf("xref\n0 %d\n", $objectCount + 1);
        $pdf .= "0000000000 65535 f \n";

        for ($objectId = 1; $objectId <= $objectCount; $objectId++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$objectId]);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R /Info %d 0 R >>\nstartxref\n%d\n%%%%EOF",
            $objectCount + 1,
            $infoObjectId,
            $startXref
        );

        file_put_contents($outputPath, $pdf);
    }

    private function escapeText(string $text): string
    {
        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\(', '\)', '', ' '],
            $text
        );
    }

    private function formatNumber(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
