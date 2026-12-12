<?php

namespace App\Support;

/**
 * Generator file Excel (.xlsx) OOXML ringan tanpa dependensi paket luar maupun ext-zip.
 */
class SimpleXlsxExporter
{
    public const STYLE_DEFAULT = 0;

    public const STYLE_TITLE = 1;

    public const STYLE_META = 2;

    public const STYLE_HEADER = 3;

    public const STYLE_TEXT = 4;

    public const STYLE_NUMBER = 5;

    public const STYLE_TOTAL_LABEL = 6;

    public const STYLE_TOTAL_NUMBER = 7;

    /** @var array<int, array{name: string, widths: array<int, int|float>, rows: array<int, array<int, array{value: mixed, type: string, style: int}>>}> */
    private array $sheets = [];

    /**
     * Tambahkan sheet baru ke workbook.
     *
     * @param  array<int, array<int, mixed>>  $rows  Tiap sel dapat berupa nilai skalar atau ['value' => ..., 'type' => 's'|'n', 'style' => int]
     * @param  array<int, int|float>  $widths
     */
    public function addSheet(string $name, array $rows, array $widths = []): self
    {
        $cleanName = preg_replace('/[\\\\\/\?\*\[\]:]/', '-', trim($name)) ?: 'Laporan';
        $cleanName = mb_substr($cleanName, 0, 31);

        $normalized = [];
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $cell) {
                if (is_array($cell) && array_key_exists('value', $cell)) {
                    $value = $cell['value'];
                    $type = $cell['type'] ?? (is_int($value) || is_float($value) ? 'n' : 's');
                    $style = (int) ($cell['style'] ?? ($type === 'n' ? self::STYLE_NUMBER : self::STYLE_TEXT));
                } else {
                    $value = $cell;
                    $type = is_int($value) || is_float($value) ? 'n' : 's';
                    $style = $type === 'n' ? self::STYLE_NUMBER : self::STYLE_TEXT;
                }

                $cells[] = [
                    'value' => $value,
                    'type' => $type,
                    'style' => $style,
                ];
            }
            $normalized[] = $cells;
        }

        $this->sheets[] = [
            'name' => $cleanName,
            'widths' => $widths,
            'rows' => $normalized,
        ];

        return $this;
    }

    public function toBinary(): string
    {
        $sheets = $this->sheets ?: [['name' => 'Laporan', 'widths' => [], 'rows' => []]];

        $files = [
            '[Content_Types].xml' => $this->contentTypesXml(count($sheets)),
            '_rels/.rels' => $this->rootRelsXml(),
            'xl/workbook.xml' => $this->workbookXml($sheets),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(count($sheets)),
            'xl/styles.xml' => $this->stylesXml(),
        ];

        foreach ($sheets as $index => $sheet) {
            $files['xl/worksheets/sheet'.($index + 1).'.xml'] = $this->worksheetXml($sheet['rows'], $sheet['widths']);
        }

        return $this->buildZip($files);
    }

    private function contentTypesXml(int $sheetCount): string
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
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<int, array{name: string}>  $sheets
     */
    private function workbookXml(array $sheets): string
    {
        $sheetTags = '';
        foreach ($sheets as $index => $sheet) {
            $id = $index + 1;
            $sheetTags .= '<sheet name="'.$this->xml($sheet['name']).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetTags.'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId'.$styleId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            .'<fonts count="5">'
            .'<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FF1F2A44"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1F2A44"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1F2A44"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF7F3EC"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  array<int, array<int, array{value: mixed, type: string, style: int}>>  $rows
     * @param  array<int, int|float>  $widths
     */
    private function worksheetXml(array $rows, array $widths): string
    {
        $colsXml = '';
        if ($widths !== []) {
            $colsXml .= '<cols>';
            foreach (array_values($widths) as $index => $width) {
                $col = $index + 1;
                $colsXml .= '<col min="'.$col.'" max="'.$col.'" width="'.$width.'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach ($rows as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $cellsXml = '';
            foreach ($row as $colIndex => $cell) {
                $ref = $this->colLetter($colIndex + 1).$rowNumber;
                $style = $cell['style'];

                if ($cell['type'] === 'n' && is_numeric($cell['value'])) {
                    $num = (string) (0 + $cell['value']);
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'" t="n"><v>'.$num.'</v></c>';
                } else {
                    $text = $this->xml((string) ($cell['value'] ?? ''));
                    $cellsXml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }
            $rowsXml .= '<row r="'.$rowNumber.'">'.$cellsXml.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$colsXml
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .'</worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function xml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Kemas berkas XML menjadi arsip ZIP valid menggunakan deflate standar (PKZIP).
     *
     * @param  array<string, string>  $files
     */
    private function buildZip(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $dosTime = $this->dosTimestamp();

        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $uncompressedLen = strlen($content);
            $compressed = gzdeflate($content, 6);
            $method = 8;

            if ($compressed === false) {
                $compressed = $content;
                $method = 0;
            }

            $compressedLen = strlen($compressed);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                $method,
                $dosTime['time'],
                $dosTime['date'],
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0
            );

            $localData .= $localHeader.$name.$compressed;

            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                $method,
                $dosTime['time'],
                $dosTime['date'],
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ).$name;

            $offset += strlen($localHeader) + $nameLen + $compressedLen;
        }

        $count = count($files);
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData.$centralDir.$eocd;
    }

    /**
     * @return array{time: int, date: int}
     */
    private function dosTimestamp(): array
    {
        $t = getdate();
        $year = max(1980, (int) $t['year']);
        $date = (($year - 1980) << 9) | ((int) $t['mon'] << 5) | (int) $t['mday'];
        $time = ((int) $t['hours'] << 11) | ((int) $t['minutes'] << 5) | ((int) $t['seconds'] >> 1);

        return ['time' => $time, 'date' => $date];
    }
}
