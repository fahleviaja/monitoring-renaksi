<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class XlsxExporter
{
    /**
     * Stream an .xlsx workbook containing a single formatted worksheet.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public function download(string $filename, string $sheetName, array $headers, iterable $rows): StreamedResponse
    {
        $allRows = [$headers];
        foreach ($rows as $row) {
            $allRows[] = array_values($row);
        }

        $binary = $this->buildWorkbook($sheetName, $allRows);

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    private function buildWorkbook(string $sheetName, array $rows): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'renaksi_xlsx_');
        if ($tempPath === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new \RuntimeException('Gagal menginisialisasi arsip XLSX.');
        }

        try {
            $safeSheetName = $this->sanitizeSheetName($sheetName);
            $sharedStrings = [];
            $sharedStringMap = [];
            $colWidths = [];
            $sheetRowsXml = '';

            foreach ($rows as $rowIndex => $row) {
                $excelRow = $rowIndex + 1;
                $styleIndex = $rowIndex === 0 ? 1 : 0;
                $sheetRowsXml .= '<row r="'.$excelRow.'">';

                foreach ($row as $colIndex => $rawValue) {
                    $colRef = $this->columnName($colIndex).$excelRow;
                    if (is_int($rawValue) || is_float($rawValue)) {
                        $len = strlen((string) $rawValue);
                        $colWidths[$colIndex] = max($colWidths[$colIndex] ?? 10, min(55, $len + 3));
                        $sheetRowsXml .= '<c r="'.$colRef.'" s="'.$styleIndex.'"><v>'.$rawValue.'</v></c>';
                        continue;
                    }

                    $text = $this->sanitizeXmlString((string) ($rawValue ?? ''));
                    $len = mb_strlen($text);
                    $colWidths[$colIndex] = max($colWidths[$colIndex] ?? 12, min(55, $len + 4));

                    if (! array_key_exists($text, $sharedStringMap)) {
                        $sharedStringMap[$text] = count($sharedStrings);
                        $sharedStrings[] = $text;
                    }
                    $sstIndex = $sharedStringMap[$text];
                    $sheetRowsXml .= '<c r="'.$colRef.'" t="s" s="'.$styleIndex.'"><v>'.$sstIndex.'</v></c>';
                }

                $sheetRowsXml .= '</row>';
            }

            $colsXml = '';
            if ($colWidths !== []) {
                $colsXml = '<cols>';
                ksort($colWidths);
                foreach ($colWidths as $colIndex => $width) {
                    $colNumber = $colIndex + 1;
                    $colsXml .= '<col min="'.$colNumber.'" max="'.$colNumber.'" width="'.$width.'" customWidth="1"/>';
                }
                $colsXml .= '</cols>';
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/sharedStrings.xml', $this->sharedStringsXml($sharedStrings));
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheetXml($colsXml, $sheetRowsXml));
            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new \RuntimeException('Gagal membaca hasil berkas XLSX.');
            }

            return $binary;
        } finally {
            @unlink($tempPath);
        }
    }

    private function columnName(int $index): string
    {
        $name = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $name = chr(65 + $mod).$name;
            $num = intdiv($num - 1, 26);
        }

        return $name;
    }

    private function sanitizeSheetName(string $name): string
    {
        $cleaned = preg_replace('/[\\\\\\/?*:\\[\\]]/', ' ', $name) ?: 'Data';
        $cleaned = trim($cleaned);

        return mb_substr($cleaned !== '' ? $cleaned : 'Data', 0, 31);
    }

    private function sanitizeXmlString(string $value): string
    {
        return preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$this->escapeXml($sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF12345A"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFE2E8F0"/></left>'
            .'<right style="thin"><color rgb="FFE2E8F0"/></right>'
            .'<top style="thin"><color rgb="FFE2E8F0"/></top>'
            .'<bottom style="thin"><color rgb="FFE2E8F0"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    /**
     * @param  list<string>  $strings
     */
    private function sharedStringsXml(array $strings): string
    {
        $items = '';
        foreach ($strings as $str) {
            $items .= '<si><t xml:space="preserve">'.$this->escapeXml($str).'</t></si>';
        }

        $count = count($strings);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="'.$count.'" uniqueCount="'.$count.'">'
            .$items
            .'</sst>';
    }

    private function worksheetXml(string $colsXml, string $sheetRowsXml): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$colsXml
            .'<sheetData>'.$sheetRowsXml.'</sheetData>'
            .'</worksheet>';
    }
}
