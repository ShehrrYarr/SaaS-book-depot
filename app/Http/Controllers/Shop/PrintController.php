<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SalesOrder;
use App\Models\Shop;
use App\Services\Catalog\BarcodeSvg;
use App\Support\Printing\PrintableDocument;
use App\Support\Printing\PrintSettings;
use App\Support\Tenancy\CurrentShop;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * Printable pages for staff: a sale as a thermal receipt or an A4 invoice,
 * a return's receipt, and quotations and orders on A4. Each checks that the
 * signed-in user may see the document. The public, signed invoice link
 * (sent by WhatsApp) is publicInvoice().
 *
 * Every action takes the {shop} route parameter first (it's already the
 * current shop), so Laravel passes the document to the right argument.
 */
final class PrintController extends Controller
{
    public function sale(Shop $shop, Sale $sale, string $layout = 'receipt'): View
    {
        abort_unless($sale->isVisibleTo(Auth::guard('web')->user()), 403);

        return $this->page(PrintableDocument::fromSale($sale), $layout,
            route($layout === 'a4' ? 'shop.sales.receipt' : 'shop.sales.invoice', $sale));
    }

    public function saleInvoice(Shop $shop, Sale $sale): View
    {
        return $this->sale($shop, $sale, 'a4');
    }

    public function saleReturn(Shop $shop, SaleReturn $saleReturn, string $layout = 'receipt'): View
    {
        abort_unless($saleReturn->isVisibleTo(Auth::guard('web')->user()), 403);

        return $this->page(PrintableDocument::fromSaleReturn($saleReturn), $layout,
            route($layout === 'a4' ? 'shop.sale-returns.receipt' : 'shop.sale-returns.a4', $saleReturn));
    }

    public function saleReturnA4(Shop $shop, SaleReturn $saleReturn): View
    {
        return $this->saleReturn($shop, $saleReturn, 'a4');
    }

    public function quotation(Shop $shop, Quotation $quotation): View
    {
        return $this->page(PrintableDocument::fromQuotation($quotation), 'a4');
    }

    public function order(Shop $shop, SalesOrder $order): View
    {
        return $this->page(PrintableDocument::fromSalesOrder($order), 'a4');
    }

    /** The customer's copy of an invoice, opened from a signed link (no sign-in). */
    public function publicInvoice(Shop $shop, Sale $sale): View
    {
        return $this->page(PrintableDocument::fromSale($sale), 'a4', public: true);
    }

    private function page(PrintableDocument $doc, string $layout, ?string $switchUrl = null, bool $public = false): View
    {
        $settings = PrintSettings::for(CurrentShop::getOrFail());

        return view('printing.page', [
            'shop' => CurrentShop::getOrFail(),
            'settings' => $settings,
            'doc' => $doc,
            'layout' => $layout === 'a4' ? 'a4' : 'receipt',
            'barcode' => $layout === 'receipt' && $settings['show_barcode'] ? BarcodeSvg::render($doc->number, 300, 50) : null,
            'switchUrl' => $switchUrl,
            'public' => $public,
        ]);
    }
}
