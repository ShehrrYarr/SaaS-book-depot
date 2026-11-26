<?php

namespace App\Services\Catalog;

use App\Models\Grade;
use App\Models\Unit;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** The Excel template for importing items: an Items sheet with examples and a "How to fill it in" sheet. */
final class ImportTemplate
{
    public function write(string $path): void
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $bold = (new Style)->setFontBold();
        $hint = (new Style)->setFontColor('6C757D');

        $writer->getCurrentSheet()->setName('Items');
        $writer->addRow(Row::fromValues(array_values(CatalogImport::COLUMNS), $bold));
        foreach (self::examples() as $example) {
            $writer->addRow(Row::fromValues(array_values(array_replace(array_fill_keys(array_keys(CatalogImport::COLUMNS), ''), $example))));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('How to fill it in');
        $writer->addRow(Row::fromValues(['Column', 'What to put in it'], $bold));
        foreach (self::help() as $column => $text) {
            $writer->addRow(Row::fromValues([CatalogImport::COLUMNS[$column], $text]));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Good to know'], $bold));
        foreach ([
            'Replace the example rows with your own. Required: Item name, Category and Retail price.',
            'One row per item. For sizes, colours or rulings, use one row per variant with the same item name, category and brand: they become one item.',
            'A row whose SKU already exists updates that item’s prices (and cost and low-stock alert). Its opening stock is ignored: use a stock adjustment.',
            'Missing categories and subcategories are created. Units and classes must already exist (lists below).',
            'Leave SKU and Barcode empty to have them generated. Numbers such as barcodes and ISBNs are safest typed as text.',
            'Up to '.CatalogImport::MAX_ROWS.' rows per file. Save as .xlsx, or as CSV (UTF-8) for Urdu text.',
        ] as $line) {
            $writer->addRow(Row::fromValues([$line], $hint));
        }
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Units', implode(', ', Unit::query()->ordered()->pluck('name')->all())]));
        $writer->addRow(Row::fromValues(['Classes', implode(', ', Grade::query()->ordered()->pluck('name')->all())]));

        $writer->close();
    }

    /** @return list<array<string, string>> */
    private static function examples(): array
    {
        $isbn = '978969000201';
        $isbn .= ProductCodes::ean13CheckDigit($isbn);

        return [
            ['name' => 'Crescent English Reader 6', 'category' => 'Textbooks', 'subcategory' => 'Middle (6–8)', 'brand' => 'Crescent Press',
                'class' => 'Class 6', 'subject' => 'English', 'edition' => '2026', 'isbn' => $isbn, 'cost_price' => '780', 'retail_price' => '980',
                'school_price' => '900', 'low_stock_threshold' => '10', 'opening_stock' => '25'],
            ['name' => 'Register 300 pages (A4)', 'category' => 'Notebooks & Registers', 'subcategory' => 'Registers', 'brand' => 'Noor Paper',
                'option1_name' => 'Ruling', 'option1' => 'Single line', 'cost_price' => '165', 'retail_price' => '240', 'wholesale_price' => '215',
                'opening_stock' => '48', 'pack_unit' => 'Dozen', 'pack_size' => '12', 'pack_retail_price' => '2700', 'pack_wholesale_price' => '2450'],
            ['name' => 'Register 300 pages (A4)', 'category' => 'Notebooks & Registers', 'subcategory' => 'Registers', 'brand' => 'Noor Paper',
                'option1_name' => 'Ruling', 'option1' => 'Four line', 'cost_price' => '170', 'retail_price' => '250', 'wholesale_price' => '225',
                'opening_stock' => '24'],
            ['name' => 'School trousers (grey)', 'category' => 'Uniforms', 'subcategory' => 'Trousers & skirts',
                'option1_name' => 'Size', 'option1' => '24', 'cost_price' => '520', 'retail_price' => '800', 'low_stock_threshold' => '3', 'opening_stock' => '8'],
            ['name' => 'School trousers (grey)', 'category' => 'Uniforms', 'subcategory' => 'Trousers & skirts',
                'option1_name' => 'Size', 'option1' => '26', 'cost_price' => '540', 'retail_price' => '850', 'low_stock_threshold' => '3', 'opening_stock' => '8'],
            ['name' => 'Sharpener (metal)', 'category' => 'Pens & Pencils', 'subcategory' => 'Erasers & sharpeners', 'brand' => 'Roshan',
                'cost_price' => '12', 'retail_price' => '20', 'opening_stock' => '120', 'pack_unit' => 'Box', 'pack_size' => '24', 'pack_retail_price' => '420'],
        ];
    }

    /** @return array<string, string> */
    private static function help(): array
    {
        return [
            'name' => 'Required. As it should read on receipts.',
            'category' => 'Required. A top-level category, e.g. Textbooks. Created if it doesn’t exist.',
            'subcategory' => 'Optional, e.g. Primary (1–5). Created if it doesn’t exist.',
            'brand' => 'Optional. Publisher or brand. New names are added.',
            'class' => 'Optional. One of your classes, e.g. Class 5 (or just 5).',
            'subject' => 'Optional, e.g. English.',
            'edition' => 'Optional, e.g. 2026.',
            'isbn' => 'Optional. 10 or 13 digits; dashes are fine.',
            'base_unit' => 'Optional. The unit stock is counted in. Empty means Piece.',
            'tax_rate' => 'Optional. GST percentage, e.g. 17. Empty means no tax.',
            'option1_name' => 'For items with variants: what the variants differ by, e.g. Size, Colour, Ruling.',
            'option1' => 'This row’s value, e.g. 28 or Blue.',
            'option2_name' => 'A second option, if any (e.g. Colour).',
            'option2' => 'This row’s value for the second option.',
            'option3_name' => 'A third option, if any.',
            'option3' => 'This row’s value for the third option.',
            'sku' => 'Optional. Your own code; generated if empty. An existing SKU updates that item’s prices.',
            'barcode' => 'Optional. The item’s own barcode if it has one; generated if empty.',
            'cost_price' => 'Optional. Purchase cost of one base unit.',
            'retail_price' => 'Required. Price of one base unit.',
            'wholesale_price' => 'Optional. Empty means the retail price.',
            'school_price' => 'Optional. Empty means the retail price.',
            'low_stock_threshold' => 'Optional. Flag as low stock at or below this; empty means the shop default.',
            'opening_stock' => 'Optional. Stock on hand now, in base units.',
            'pack_unit' => 'Optional. Also sold in a pack, e.g. Dozen, Box, Ream. Applies to all variants of the item.',
            'pack_size' => 'Base units in one pack, e.g. 12. Empty uses the unit’s usual size.',
            'pack_barcode' => 'Optional, items without variants only. Generated if empty.',
            'pack_retail_price' => 'Required when there’s a pack.',
            'pack_wholesale_price' => 'Optional.',
            'pack_school_price' => 'Optional.',
        ];
    }
}
