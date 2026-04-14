<?php

declare(strict_types=1);

namespace WorkshopPacket;

final class PdfPage
{
    private const FONT_MAP = [
        'Helvetica' => 'F1',
        'Helvetica-Bold' => 'F2',
        'Courier' => 'F3',
    ];

    private array $operations = [];

    public function __construct(
        private float $width = 595.0,
        private float $height = 842.0
    ) {
    }

    public function getWidth(): float
    {
        return $this->width;
    }

    public function getHeight(): float
    {
        return $this->height;
    }

    public function fillRectangle(
        float $x,
        float $topY,
        float $width,
        float $height,
        array $fillColor,
        array $strokeColor = [0.0, 0.0, 0.0],
        float $lineWidth = 1.0
    ): void {
        $pdfY = $this->height - $topY - $height;

        $this->operations[] = sprintf(
            'q %s w %s RG %s rg %s %s %s %s re B Q',
            $this->formatNumber($lineWidth),
            $this->formatColor($strokeColor),
            $this->formatColor($fillColor),
            $this->formatNumber($x),
            $this->formatNumber($pdfY),
            $this->formatNumber($width),
            $this->formatNumber($height)
        );
    }

    public function rectangle(
        float $x,
        float $topY,
        float $width,
        float $height,
        array $strokeColor = [0.0, 0.0, 0.0],
        float $lineWidth = 1.0
    ): void {
        $pdfY = $this->height - $topY - $height;

        $this->operations[] = sprintf(
            'q %s w %s RG %s %s %s %s re S Q',
            $this->formatNumber($lineWidth),
            $this->formatColor($strokeColor),
            $this->formatNumber($x),
            $this->formatNumber($pdfY),
            $this->formatNumber($width),
            $this->formatNumber($height)
        );
    }

    public function line(
        float $x1,
        float $topY1,
        float $x2,
        float $topY2,
        array $strokeColor = [0.0, 0.0, 0.0],
        float $lineWidth = 1.0
    ): void {
        $pdfY1 = $this->height - $topY1;
        $pdfY2 = $this->height - $topY2;

        $this->operations[] = sprintf(
            'q %s w %s RG %s %s m %s %s l S Q',
            $this->formatNumber($lineWidth),
            $this->formatColor($strokeColor),
            $this->formatNumber($x1),
            $this->formatNumber($pdfY1),
            $this->formatNumber($x2),
            $this->formatNumber($pdfY2)
        );
    }

    public function text(
        float $x,
        float $topY,
        string $text,
        float $fontSize = 12.0,
        string $font = 'Helvetica',
        array $color = [0.0, 0.0, 0.0]
    ): void {
        $fontResource = self::FONT_MAP[$font] ?? self::FONT_MAP['Helvetica'];
        $baselineY = $this->height - $topY - $fontSize;

        $this->operations[] = sprintf(
            'BT /%s %s Tf %s rg 1 0 0 1 %s %s Tm (%s) Tj ET',
            $fontResource,
            $this->formatNumber($fontSize),
            $this->formatColor($color),
            $this->formatNumber($x),
            $this->formatNumber($baselineY),
            $this->escapeText($text)
        );
    }

    public function render(): string
    {
        return implode("\n", $this->operations) . "\n";
    }

    private function formatNumber(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    private function formatColor(array $rgb): string
    {
        return implode(
            ' ',
            array_map(
                fn (float $component): string => $this->formatNumber($component),
                [
                    $rgb[0] ?? 0.0,
                    $rgb[1] ?? 0.0,
                    $rgb[2] ?? 0.0,
                ]
            )
        );
    }

    private function escapeText(string $text): string
    {
        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\(', '\)', '', ' '],
            $text
        );
    }
}
