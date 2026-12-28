<?php

namespace App\Services\Reporting;

use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XMLWriter;
use ZipArchive;

class ExcelDownload
{
    public function response(string $filename, string $title, array $criteria, array $headers, iterable $rows): StreamedResponse
    {
        $metadata = [[$title], ['Tạo lúc', now()->format('d/m/Y H:i:s')], ...$criteria,
            ['Báo cáo trích xuất từ hệ thống, dùng để tham khảo.'], [], $headers];

        return response()->streamDownload(function () use ($metadata, $rows) {
            $path = tempnam(sys_get_temp_dir(), 'nckh-xlsx-');
            if ($path === false) {
                throw new RuntimeException('Không thể tạo tệp báo cáo tạm.');
            }

            try {
                $zip = new ZipArchive;
                if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                    throw new RuntimeException('Không thể tạo tệp Excel.');
                }

                $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
                    .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
                $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
                    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
                $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
                    .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    .'<sheets><sheet name="Báo cáo NCKH" sheetId="1" r:id="rId1"/></sheets></workbook>');
                $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
                    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
                $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet($metadata, $rows));

                if (! $zip->close() || readfile($path) === false) {
                    throw new RuntimeException('Không thể xuất tệp Excel.');
                }
            } finally {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }, Str::slug($filename).'-'.now()->format('Ymd-His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function sheet(array $metadata, iterable $rows): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNs(null, 'worksheet', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->writeRaw('<cols><col min="1" max="1" width="10" customWidth="1"/>'
            .'<col min="2" max="2" width="20" customWidth="1"/>'
            .'<col min="3" max="3" width="45" customWidth="1"/>'
            .'<col min="4" max="16" width="26" customWidth="1"/></cols>');
        $xml->startElement('sheetData');
        foreach ($metadata as $row) {
            $this->row($xml, $row);
        }
        foreach ($rows as $row) {
            $this->row($xml, $row);
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function row(XMLWriter $xml, array $cells): void
    {
        $xml->startElement('row');
        foreach ($cells as $value) {
            $xml->startElement('c');
            if (is_int($value)) {
                $xml->writeElement('v', (string) $value);
            } else {
                // Explicit text cells preserve Vietnamese and never execute user-entered formulas.
                $xml->writeAttribute('t', 'inlineStr');
                $xml->startElement('is');
                $xml->startElement('t');
                $xml->writeAttribute('xml:space', 'preserve');
                $xml->text(mb_substr(preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '', 0, 32767));
                $xml->endElement();
                $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endElement();
    }
}
