<?php

namespace App\Services;

use ZipArchive;

class ProductRateWorkbook
{
    // An XLSX file is a ZIP archive containing a workbook and its worksheets.
    public function create($rates): string
    {
        $path = tempnam(sys_get_temp_dir(), 'jcm');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the Excel workbook.');
        }

        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
            <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
            <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
            <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
        </Types>');
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
        </Relationships>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
            <sheets><sheet name="Product rates" sheetId="1" r:id="rId1"/></sheets>
        </workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
        </Relationships>');

        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
            <sheetViews><sheetView workbookViewId="0"><pane xSplit="3" ySplit="1" topLeftCell="D2" state="frozen"/></sheetView></sheetViews>
            <cols>
                <col min="1" max="1" width="10" customWidth="1"/>
                <col min="2" max="2" width="34" customWidth="1"/>
                <col min="3" max="9" width="17" customWidth="1"/>
                <col min="10" max="10" hidden="1" width="12" customWidth="1"/>
                <col min="11" max="15" width="22" customWidth="1"/>
            </cols><sheetData>';
        $headers = ProductBulkUpdateService::HEADERS;
        $labels = array_combine($headers, [
            'Rate ID', 'Product', 'Unit', 'Cost', 'Selling', 'Discount %', 'Offer Amount',
            'Final', 'Stock', 'Version', 'New Cost', 'New Selling', 'New Discount %',
            'New Offer Amount', 'Stock In',
        ]);
        $sheet .= $this->row(1, $labels);
        $line = 2;
        foreach ($rates as $rate) {
            $sheet .= $this->row($line++, $rate);
        }
        $sheet .= '</sheetData><autoFilter ref="A1:O'.($line - 1).'"/></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        if (!$zip->close()) {
            throw new \RuntimeException('Could not save the Excel workbook.');
        }

        return $path;
    }

    private function row(int $line, array $data): string
    {
        $xml = '<row r="'.$line.'">';
        foreach (ProductBulkUpdateService::HEADERS as $index => $key) {
            $address = chr(65 + $index).$line;
            $value = $data[$key] ?? '';
            if (is_numeric($value) && !in_array($key, ['product', 'unit', 'version'])) {
                $xml .= '<c r="'.$address.'"><v>'.$value.'</v></c>';
            } else {
                $text = htmlspecialchars($value, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
                $xml .= '<c r="'.$address.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }
}
