{{-- Print and Excel buttons for a report page's header (the component has an export() action). --}}
<a href="{{ route('shop.reports.index') }}" wire:navigate class="btn btn-sm btn-light"><i class="ri-bar-chart-2-line me-1"></i>All reports</a>
<button type="button" class="btn btn-sm btn-light" x-on:click="window.print()"><i class="ri-printer-line me-1"></i>Print</button>
<button type="button" class="btn btn-sm btn-success" wire:click="export" wire:loading.attr="disabled" wire:target="export">
    <span wire:loading.remove wire:target="export"><i class="ri-file-excel-2-line me-1"></i>Excel</span>
    <span wire:loading wire:target="export"><span class="spinner-border spinner-border-sm me-1"></span>Preparing…</span>
</button>
