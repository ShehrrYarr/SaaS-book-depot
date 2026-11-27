<?php

namespace App\Support\Printing;

use App\Models\Shop;

/**
 * A shop's Print & invoice settings (shops.settings → print.*), with
 * defaults for anything not set yet.
 */
final class PrintSettings
{
    public const DEFAULTS = [
        'receipt_width' => '80',           // thermal roll: 80 or 58 mm
        'receipt_logo' => false,           // most thermal printers print logos poorly
        'invoice_logo' => true,
        'header_text' => '',               // under the shop's name, e.g. a line in Urdu
        'receipt_footer' => 'Thank you for shopping with us!',
        'invoice_footer' => 'Goods once sold can be exchanged within 7 days with this invoice.',
        'show_tax_numbers' => true,        // NTN / STRN, when the shop has them
        'show_balance' => true,            // the customer's account balance on their documents
        'show_barcode' => true,            // the invoice number as a barcode on receipts, for returns
        'after_sale' => 'receipt',         // what the till prints after a sale: receipt, invoice or none
        'auto_print' => false,             // print straight away (with Chrome's kiosk printing there's no dialog)
    ];

    public const WIDTHS = ['80' => '80 mm (standard)', '58' => '58 mm (narrow)'];

    public const AFTER_SALE = ['receipt' => 'Receipt (thermal)', 'invoice' => 'A4 invoice', 'none' => 'Nothing (print on request)'];

    /** @return array<string, mixed> */
    public static function for(Shop $shop): array
    {
        return array_replace(self::DEFAULTS, array_intersect_key((array) $shop->setting('print', []), self::DEFAULTS));
    }
}
