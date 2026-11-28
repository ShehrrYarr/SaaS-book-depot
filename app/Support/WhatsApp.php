<?php

namespace App\Support;

use App\Models\Sale;
use App\Models\SaleReturn;

/**
 * WhatsApp sharing through wa.me links: the staff member's own WhatsApp
 * opens with the message filled in (nothing is sent from the server).
 */
final class WhatsApp
{
    /** A Pakistani number as WhatsApp wants it: 0300-1234567 → 923001234567. Null if it doesn't look like a phone number. */
    public static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return match (true) {
            strlen($digits) === 11 && str_starts_with($digits, '03') => '92'.substr($digits, 1),
            strlen($digits) === 10 && str_starts_with($digits, '3') => '92'.$digits,
            strlen($digits) === 14 && str_starts_with($digits, '0092') => substr($digits, 2),
            strlen($digits) >= 11 && strlen($digits) <= 15 && ! str_starts_with($digits, '0') => $digits,
            default => null,
        };
    }

    /** wa.me link; without a number WhatsApp asks whom to send it to. */
    public static function link(?string $phone, string $message): string
    {
        $number = self::phone($phone);

        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode($message);
    }

    /** A chat with BookDepot itself (the landing page and the demo), a first message already typed. */
    public static function contact(string $message = ''): string
    {
        return self::link(config('bookdepot.contact.whatsapp'),
            $message ?: 'Assalam-o-Alaikum, I’d like to know more about '.config('app.name').' for my shop.');
    }

    public static function saleMessage(Sale $sale): string
    {
        $sale->loadMissing(['customer', 'shop']);
        $customer = $sale->customer;
        $greeting = $customer && ! $customer->is_walk_in ? "Assalam-o-Alaikum {$customer->name}," : 'Assalam-o-Alaikum,';

        $lines = [
            $greeting,
            "Thank you for shopping at {$sale->shop->name}.",
            "Invoice {$sale->number} ({$sale->sale_date->format('d/m/Y')}): ".money($sale->total),
        ];
        if (Decimal::isPositive($sale->credit)) {
            $lines[] = 'On your account: '.money($sale->credit).'. Your balance is now '.money($customer->balance).'.';
        }
        $lines[] = 'View or print your invoice: '.$sale->publicUrl();

        return implode("\n", $lines);
    }

    public static function forSale(Sale $sale): string
    {
        return self::link($sale->customer?->is_walk_in ? null : $sale->customer?->phone, self::saleMessage($sale));
    }

    public static function forReturn(SaleReturn $return): string
    {
        $return->loadMissing(['customer', 'shop']);
        $message = "Your return {$return->number} at {$return->shop->name}: ".money($return->total).' ('.$return->return_date->format('d/m/Y').').';

        return self::link($return->customer?->is_walk_in ? null : $return->customer?->phone, $message);
    }
}
