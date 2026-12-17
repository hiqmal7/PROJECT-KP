<?php

namespace App\Services;

use Illuminate\Support\Facades\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class XlsxWriter
{
    /**
     * Unduh workbook .xlsx tanpa dependensi eksternal (menggunakan ZipArchive bawaan PHP).
     *
     * @param  array<int, array{name: string, title?: string, subtitle?: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, widths?: array<int, float>}>  $sheets
     */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        return Response::streamDownload(function () use ($sheets) {
            $path = tempnam(sys_get_temp_dir(), 'xlsx_');

            if ($path === false) {
                throw new RuntimeException('Gagal membuat berkas sementara Excel.');
            }

            try {
                self::write($path, $sheets);
                readfile($path);
            } finally {
                @unlink($path);
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<int, array{name: string, title?: string, subtitle?: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, widths?: array<int, float>}>  $sheets
     */
    private static function write(string $path, array $sheets): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes(count($sheets)));
        $zip->addFromString('_rels/.rels', self::packageRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($sheets)));
        $zip->addFromString('xl/styles.xml', self::styles());

        foreach (array_values($sheets) as $index => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', self::worksheet($sheet));
        }

        $zip->close();
    }

    /**
     * @param  array<int, array{name: string}>  $sheets
     */
    private static function contentTypes(int $sheetCount): string
    {
        $overrides = '';

        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$overrides
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function packageRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array{name: string}>  $sheets
     */
    private static function workbook(array $sheets): string
    {
        $entries = '';

        foreach (array_values($sheets) as $index => $sheet) {
            $name = self::sheetName((string) ($sheet['name'] ?? 'Sheet'.($index + 1)));
            $entries .= '<sheet name="'.self::escape($name).'" sheetId="'.($index + 1).'" r:id="rId'.($index + 1).'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$entries.'</sheets>'
            .'</workbook>';
    }

    private static function workbookRels(int $sheetCount): string
    {
        $relationships = '';

        for ($i = 1; $i <= $sheetCount; $i++) {
            $relationships .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }

        $relationships .= '<Relationship Id="rId'.($sheetCount + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships.'</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFDCE6F1"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFB4C6E7"/></left>'
            .'<right style="thin"><color rgb="FFB4C6E7"/></right>'
            .'<top style="thin"><color rgb="FFB4C6E7"/></top>'
            .'<bottom style="thin"><color rgb="FFB4C6E7"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  array{name: string, title?: string, subtitle?: string, headers: array<int, string>, rows: array<int, array<int, mixed>>, widths?: array<int, float>}  $sheet
     */
    private static function worksheet(array $sheet): string
    {
        $headers = array_values($sheet['headers']);
        $rows = array_values($sheet['rows']);
        $columnCount = max(count($headers), 1);
        $lastColumn = self::columnName($columnCount);

        $title = trim((string) ($sheet['title'] ?? ''));
        $subtitle = trim((string) ($sheet['subtitle'] ?? ''));
        $hasTitleBlock = $title !== '' || $subtitle !== '';

        $cursor = 1;
        $xmlRows = '';
        $merges = [];

        if ($title !== '') {
            $xmlRows .= self::row($cursor, [[$title, 3]], $columnCount);
            $merges[] = 'A'.$cursor.':'.$lastColumn.$cursor;
            $cursor++;
        }

        if ($subtitle !== '') {
            $xmlRows .= self::row($cursor, [[$subtitle, 4]], $columnCount);
            $merges[] = 'A'.$cursor.':'.$lastColumn.$cursor;
            $cursor++;
        }

        if ($hasTitleBlock) {
            $cursor++;
        }

        $headerRow = $cursor;
        $headerCells = [];

        foreach ($headers as $header) {
            $headerCells[] = [(string) $header, 1];
        }

        $xmlRows .= self::row($headerRow, $headerCells, $columnCount);
        $cursor++;

        foreach ($rows as $row) {
            $cells = [];

            foreach (array_values($row) as $value) {
                $cells[] = [$value, 2];
            }

            $xmlRows .= self::row($cursor, $cells, $columnCount);
            $cursor++;
        }

        $cols = '';

        foreach (array_values((array) ($sheet['widths'] ?? [])) as $index => $width) {
            $column = $index + 1;
            $cols .= '<col min="'.$column.'" max="'.$column.'" width="'.((float) $width).'" customWidth="1"/>';
        }

        $pane = '<pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/>';

        $mergeXml = '';

        if ($merges !== []) {
            $mergeXml = '<mergeCells count="'.count($merges).'">';
            foreach ($merges as $merge) {
                $mergeXml .= '<mergeCell ref="'.$merge.'"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0">'.$pane.'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .($cols !== '' ? '<cols>'.$cols.'</cols>' : '')
            .'<sheetData>'.$xmlRows.'</sheetData>'
            .$mergeXml
            .'</worksheet>';
    }

    /**
     * @param  array<int, array{0: mixed, 1: int}>  $cells
     */
    private static function row(int $rowNumber, array $cells, int $columnCount): string
    {
        $xml = '<row r="'.$rowNumber.'">';

        for ($column = 1; $column <= $columnCount; $column++) {
            $reference = self::columnName($column).$rowNumber;
            $cell = $cells[$column - 1] ?? null;
            $value = $cell[0] ?? null;
            $style = $cell[1] ?? 0;

            if ($value === null || $value === '') {
                $xml .= '<c r="'.$reference.'" s="'.$style.'"/>';

                continue;
            }

            if (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$reference.'" s="'.$style.'"><v>'.$value.'</v></c>';

                continue;
            }

            $xml .= '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::escape((string) $value).'</t></is></c>';
        }

        return $xml.'</row>';
    }

    private static function columnName(int $column): string
    {
        $name = '';

        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)).$name;
            $column = intdiv($column, 26);
        }

        return $name;
    }

    private static function sheetName(string $name): string
    {
        $name = preg_replace('/[\\[\\]\\*\\?\\/\\\\:]/', ' ', $name) ?? $name;
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? $name);

        if ($name === '') {
            return 'Sheet';
        }

        return mb_substr($name, 0, 31);
    }

    private static function escape(string $value): string
    {
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
