<?php

namespace App\Services\Shops;

/**
 * What a new shop's catalog starts with. Units and classes are always added;
 * the category tree is optional (a tick box when the Super Admin creates
 * the shop). Shops can rename or remove all of it.
 */
final class StarterCatalog
{
    /** @return list<array{0: string, 1: string, 2: ?int}> name, short name, usual pack size */
    public static function units(): array
    {
        return [
            ['Piece', 'pc', null],
            ['Sheet', 'sheet', null],
            ['Set', 'set', null],
            ['Pair', 'pair', null],
            ['Dozen', 'dz', 12],
            ['Packet', 'pkt', null],
            ['Box', 'box', null],
            ['Bundle', 'bdl', null],
            ['Ream', 'ream', 500],
            ['Carton', 'ctn', null],
        ];
    }

    /** @return list<string> */
    public static function grades(): array
    {
        return [
            'Playgroup', 'Nursery', 'Prep',
            ...array_map(fn (int $n) => "Class {$n}", range(1, 10)),
            '1st Year', '2nd Year',
        ];
    }

    /** @return list<array{0: string, 1: string, 2: list<string>}> name, SKU code, subcategories */
    public static function categories(): array
    {
        return [
            ['Textbooks', 'TXT', ['Pre-school', 'Primary (1–5)', 'Middle (6–8)', 'Matric (9–10)', 'Intermediate', 'O & A Levels', 'Guides & keys', 'Dictionaries']],
            ['Notebooks & Registers', 'NBK', ['Exercise books', 'Registers', 'Drawing & practical books', 'Diaries & planners']],
            ['Pens & Pencils', 'PEN', ['Ball pens', 'Gel pens', 'Fountain pens & ink', 'Pencils', 'Markers & highlighters', 'Erasers & sharpeners']],
            ['Uniforms', 'UNI', ['Shirts', 'Trousers & skirts', 'Sweaters & blazers', 'Ties, belts & badges', 'Socks']],
            ['Cards', 'CRD', ['Greeting cards', 'Flash cards', 'Index & pasting cards']],
            ['Chart & Craft Papers', 'PPR', ['Chart paper', 'Craft & colour paper', 'Printing paper']],
            ['Geometry, Art & Lab', 'GEO', ['Geometry boxes', 'Colours & paints', 'Art supplies', 'Lab essentials', 'Calculators']],
        ];
    }

    /** @return list<string> */
    public static function expenseCategories(): array
    {
        return [
            'Rent', 'Electricity & utilities', 'Salaries & wages', 'Transport & delivery', 'Shop supplies',
            'Tea & refreshments', 'Repairs & maintenance', 'Bank charges', 'Other',
        ];
    }
}
