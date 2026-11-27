<?php

namespace App\Support\Reports;

use App\Support\Tenancy\CurrentShop;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A report as an Excel file: the shop's name, the report's title and
 * period, then a table. Numbers go in as numbers (so the sheet can total
 * them); anything else, including codes that look like numbers (phones,
 * barcodes), goes in as text. Pass amounts through Spreadsheet::number().
 */
final class Spreadsheet
{
    public const MONEY_FORMAT = '#,##0.00';

    public const QUANTITY_FORMAT = '#,##0.###';

    /**
     * @param  list<string>  $lines  shown under the title (period, filters…)
     * @param  array<string, string>  $headings  key => heading; a key ending in ":money" or ":qty" formats that column
     * @param  iterable<array<string, mixed>>  $rows  keyed like the headings (without the suffix)
     * @param  array<string, mixed>|null  $totals  a bold last row, keyed like the rows
     */
    public static function download(string $title, array $lines, array $headings, iterable $rows, ?array $totals = null): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'bookdepot-report-');

        $columns = [];
        foreach ($headings as $key => $label) {
            [$name, $format] = array_pad(explode(':', $key, 2), 2, null);
            $columns[$name] = ['label' => $label, 'format' => $format];
        }

        $options = new Options;
        $options->setColumnWidth(34, 1);
        if (count($columns) > 1) {
            $options->setColumnWidthForRange(16, 2, count($columns));
        }

        $writer = new Writer($options);
        $writer->openToFile($path);

        $bold = (new Style)->setFontBold();
        $muted = (new Style)->setFontColor('6C757D');
        $styles = [
            'money' => (new Style)->setFormat(self::MONEY_FORMAT),
            'qty' => (new Style)->setFormat(self::QUANTITY_FORMAT),
        ];
        $boldStyles = [
            'money' => (new Style)->setFontBold()->setFormat(self::MONEY_FORMAT),
            'qty' => (new Style)->setFontBold()->setFormat(self::QUANTITY_FORMAT),
        ];

        $shop = CurrentShop::get();
        $writer->addRow(Row::fromValues([$shop?->name ?? config('app.name')], (new Style)->setFontBold()->setFontSize(14)));
        $writer->addRow(Row::fromValues([$title], $bold));
        foreach ($lines as $line) {
            $writer->addRow(Row::fromValues([$line], $muted));
        }
        $writer->addRow(Row::fromValues(['Made '.now()->format('j M Y, g:i a')], $muted));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(array_column($columns, 'label'), $bold));

        $write = function (array $row, bool $isTotal) use ($writer, $columns, $styles, $boldStyles) {
            $cells = [];
            foreach ($columns as $name => $column) {
                $value = $row[$name] ?? null;
                $style = $column['format'] !== null && (is_int($value) || is_float($value))
                    ? ($isTotal ? $boldStyles : $styles)[$column['format']] ?? null
                    : null;
                $cells[] = Cell::fromValue(is_scalar($value) || $value === null ? $value : (string) $value, $style ?? ($isTotal ? (new Style)->setFontBold() : null));
            }
            $writer->addRow(new Row($cells));
        };

        foreach ($rows as $row) {
            $write($row, false);
        }
        if ($totals !== null) {
            $write($totals, true);
        }

        $writer->close();

        $name = str($title)->slug()->append('-', now()->format('Y-m-d'), '.xlsx')->toString();

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** An amount or quantity (decimal string) as a number for a cell; blank stays blank. */
    public static function number(string|int|float|null $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
