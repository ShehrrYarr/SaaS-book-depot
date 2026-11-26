<div class="label">
    @if ($showShop) <div class="shop">{{ $shop->name }}</div> @endif
    <div class="name">{{ $unit->variant->product->name }}</div>
    @php($details = array_filter([$unit->variant->label(), $unit->is_base ? null : $unit->label(), $showSku ? $unit->variant->sku : null]))
    @if ($details) <div class="meta">{{ implode(' · ', $details) }}</div> @endif
    @if ($barcodes[$unit->id] ?? null)
        <div class="barcode">{!! $barcodes[$unit->id] !!}</div>
        <div class="code">{{ $unit->barcode }}</div>
    @endif
    @if ($showPrice) <div class="price">{{ money($unit->priceFor($level)) }}</div> @endif
</div>
