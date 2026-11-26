<div>
    <x-page-header title="Dashboard & charts" :breadcrumbs="['Playground' => route('dev.playground'), 'Dashboard & charts' => null]">
        <x-slot:actions>
            <button type="button" class="btn btn-sm btn-primary" wire:click="shuffle" wire:loading.attr="disabled" wire:target="shuffle">
                <span wire:loading.remove wire:target="shuffle"><i class="ri-refresh-line me-1"></i></span>
                <span wire:loading wire:target="shuffle" class="spinner-border spinner-border-sm me-1" role="status"></span>
                Shuffle chart data
            </button>
        </x-slot:actions>
    </x-page-header>

    @include('livewire.dev.playground.partials.spa-stats')

    <div class="row">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Monthly sales <span class="text-muted fw-normal fs-12">(sample data)</span></h5>
                </div>
                <div class="card-body">
                    <div wire:ignore
                         x-data="apexChart({
                             chart: { type: 'area', height: 300 },
                             series: [{ name: 'Sales', data: @js($sales) }],
                             xaxis: { categories: ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'] },
                             yaxis: { labels: { formatter: (value) => 'Rs ' + Math.round(value / 1000) + 'k' } },
                             colors: ['--bs-primary'],
                             stroke: { curve: 'smooth', width: 2 },
                             fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                         })"
                         x-on:playground-sales-updated.window="updateSeries($event.detail.series)">
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment methods</h5>
                </div>
                <div class="card-body">
                    <div wire:ignore
                         x-data="apexChart({
                             chart: { type: 'donut', height: 300 },
                             series: [55, 30, 15],
                             labels: ['Cash in Hand', 'Bank transfer', 'Card machine'],
                             colors: ['--bs-success', '--bs-primary', '--bs-warning'],
                             legend: { position: 'bottom' },
                         })">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card card-h-100">
                <div class="card-body">
                    <h6 class="fw-semibold">Livewire round trip</h6>
                    <p class="text-muted">Each click goes to the server and back without reloading the page.</p>
                    <div class="hstack gap-3">
                        <button type="button" class="btn btn-outline-primary" wire:click="increment">
                            <i class="ri-add-line me-1"></i>Add one
                        </button>
                        <span class="fs-3 fw-semibold" data-testid="counter">{{ $counter }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-h-100">
                <div class="card-body">
                    <h6 class="fw-semibold">Tooltips and theme</h6>
                    <p class="text-muted">Switch light/dark in the header: both charts redraw with the new colours.</p>
                    <div class="hstack gap-2">
                        <button type="button" class="btn btn-light" x-tooltip="'Alpine tooltip: cleans itself up'">Hover me</button>
                        <button type="button" class="btn btn-light" data-bs-toggle="tooltip" data-bs-title="Data-attribute tooltip, set up by spa.js">Or me</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
