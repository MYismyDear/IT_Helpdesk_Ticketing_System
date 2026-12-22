<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Generates clean, valid PDF 1.4 tabular report documents without external dependencies.
 */
final class SimplePdf
{
    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, string>> $rows
     */
    public static function buildReport(string $title, string $subtitle, array $headers, array $rows): string
    {
        $lines = [];
        $lines[] = $title;
        $lines[] = $subtitle;
        $lines[] = str_repeat('-', 95);
        $lines[] = implode(' | ', array_map(static fn (string $h): string => self::ascii($h, 18), $headers));
        $lines[] = str_repeat('-', 95);

        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $idx => $cell) {
                $width = $idx === 1 ? 26 : 14;
                $cells[] = str_pad(self::ascii((string) $cell, $width), $width);
            }
            $lines[] = implode(' | ', $cells);
        }

        if ($rows === []) {
            $lines[] = 'No matching records found for selected filters.';
        }

        $pages = array_chunk($lines, 44);
        $objects = [];
        $pageObjectIds = [];
        $fontObjectId = 3;

        // 1: Catalog, 2: Pages, 3: Helvetica Font
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";

        $nextId = 4;
        foreach ($pages as $pageLines) {
            $streamContent = "BT\n/F1 9 Tf\n36 760 Td\n14 TL\n";
            foreach ($pageLines as $i => $line) {
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                if ($i === 0) {
                    $streamContent .= "({$escaped}) Tj\n";
                } else {
                    $streamContent .= "T* ({$escaped}) Tj\n";
                }
            }
            $streamContent .= "ET\n";

            $contentObjId = $nextId++;
            $pageObjId = $nextId++;
            $objects[$contentObjId] = "<< /Length " . strlen($streamContent) . " >>\nstream\n{$streamContent}endstream";
            $objects[$pageObjId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 {$fontObjectId} 0 R >> >> /Contents {$contentObjId} 0 R >>";
            $pageObjectIds[] = $pageObjId;
        }

        $kids = implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageObjectIds));
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count " . count($pageObjectIds) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
        return $pdf;
    }

    private static function ascii(string $text, int $maxLen): string
    {
        $clean = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        if (strlen($clean) > $maxLen) {
            return substr($clean, 0, max(1, $maxLen - 2)) . '..';
        }
        return $clean;
    }
}
