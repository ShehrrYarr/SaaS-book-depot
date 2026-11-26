<div>
    <x-page-header title="Import items" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Products' => route('shop.products.index'), 'Import' => null]" />

    @if ($result)
        <div class="alert alert-success d-flex gap-3 align-items-start" role="status">
            <i class="ri-checkbox-circle-line fs-4"></i>
            <div class="flex-grow-1">
                <strong>Import finished.</strong>
                Added {{ $result['created'] }} {{ Str::plural('item', $result['created']) }} ({{ $result['variants'] }} {{ Str::plural('variant', $result['variants']) }})
                and updated the prices of {{ $result['updated'] }}.
                @if ($result['skipped']) {{ $result['skipped'] }} {{ Str::plural('row', $result['skipped']) }} with problems were skipped. @endif
                @if ($result['failed'])
                    <ul class="mb-0 mt-2 fs-13">
                        @foreach ($result['failed'] as $failure)
                            <li>Row {{ $failure['line'] }} ({{ $failure['name'] }}): {{ implode(' ', $failure['messages']) }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-2"><a href="{{ route('shop.products.index') }}" wire:navigate class="alert-link">View products</a></div>
            </div>
            <button type="button" class="btn-close" aria-label="Dismiss" wire:click="startOver"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">1. Get the template</h5></div>
                <div class="card-body">
                    <p class="fs-13 text-muted">The template has a column for everything an item can have, example rows, and a sheet explaining each column.</p>
                    <a href="{{ route('shop.products.import.template') }}" class="btn btn-light w-100"><i class="ri-file-excel-2-line me-1"></i>Download the Excel template</a>
                    <ul class="fs-13 text-muted mt-4 mb-0 ps-3">
                        <li>One row per item; for sizes or colours, one row per variant with the same item name.</li>
                        <li>A row whose SKU already exists updates that item’s prices: handy for each year’s new price list.</li>
                        <li>Missing categories are created. Units and classes must already exist.</li>
                        <li>Up to {{ number_format($maxRows) }} rows per file.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">2. Upload your file</h5></div>
                <div class="card-body">
                    <input type="file" accept=".xlsx,.csv" wire:model="file" aria-label="Spreadsheet to import"
                           @class(['form-control', 'is-invalid' => $errors->has('file')])>
                    @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text" wire:loading.remove wire:target="file">Excel (.xlsx) or CSV. Nothing is saved until you press Import.</div>
                    <div class="form-text text-primary" wire:loading wire:target="file"><span class="spinner-border spinner-border-sm me-1"></span>Uploading and checking…</div>
                </div>
            </div>

            @if ($summary)
                <div class="card">
                    <div class="card-header hstack flex-wrap gap-2">
                        <h5 class="card-title mb-0 flex-grow-1">3. Check and import</h5>
                        <span class="fs-13 text-muted"><i class="ri-file-line me-1"></i>{{ $summary['file'] }}</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 text-center mb-4">
                            <div class="col-6 col-md-3"><div class="border rounded-3 p-3"><div class="fs-4 fw-semibold">{{ number_format($summary['rows']) }}</div><div class="fs-12 text-muted">rows read</div></div></div>
                            <div class="col-6 col-md-3"><div class="border rounded-3 p-3"><div class="fs-4 fw-semibold text-success">{{ number_format($summary['creates']) }}</div><div class="fs-12 text-muted">new items ({{ $summary['variants'] }} variants)</div></div></div>
                            <div class="col-6 col-md-3"><div class="border rounded-3 p-3"><div class="fs-4 fw-semibold text-info">{{ number_format($summary['updates']) }}</div><div class="fs-12 text-muted">price updates</div></div></div>
                            <div class="col-6 col-md-3"><div class="border rounded-3 p-3"><div @class(['fs-4 fw-semibold', 'text-danger' => $summary['problemRows'] > 0])>{{ number_format($summary['problemRows']) }}</div><div class="fs-12 text-muted">rows with problems</div></div></div>
                        </div>

                        @if ($summary['tooMany'])
                            <div class="alert alert-warning py-2 fs-13">Only the first {{ number_format($maxRows) }} rows were read. Split the file and import the rest separately.</div>
                        @endif
                        @if ($summary['unknown'])
                            <div class="alert alert-light py-2 fs-13">These columns aren’t recognised and are ignored: {{ implode(', ', $summary['unknown']) }}.</div>
                        @endif
                        @if ($summary['newCategories'])
                            <div class="alert alert-info py-2 fs-13">New categories will be created: {{ implode(', ', $summary['newCategories']) }}.</div>
                        @endif

                        @if ($summary['problems'])
                            <div class="hstack mb-2">
                                <h6 class="fw-semibold mb-0 flex-grow-1 text-danger">Rows with problems (skipped)</h6>
                                <button type="button" class="btn btn-sm btn-light" wire:click="downloadProblems"><i class="ri-download-2-line me-1"></i>Download as CSV</button>
                            </div>
                            <div class="table-responsive mb-4" style="max-height: 20rem">
                                <table class="table table-sm align-middle mb-0 fs-13">
                                    <thead class="table-light"><tr><th scope="col">Row</th><th scope="col">Item</th><th scope="col">Problem</th></tr></thead>
                                    <tbody>
                                        @foreach ($summary['problems'] as $problem)
                                            <tr wire:key="problem-{{ $problem['line'] }}">
                                                <td class="fw-semibold">{{ $problem['line'] }}</td>
                                                <td>{{ $problem['name'] ?: '—' }}</td>
                                                <td class="text-danger">{{ implode(' ', $problem['messages']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($summary['problemRows'] > count($summary['problems']))
                                <p class="fs-12 text-muted">Showing the first {{ count($summary['problems']) }}; the CSV has them all.</p>
                            @endif
                        @endif

                        @if ($summary['preview'])
                            <h6 class="fw-semibold">New items</h6>
                            <div class="table-responsive mb-4" style="max-height: 20rem">
                                <table class="table table-sm align-middle mb-0 fs-13">
                                    <thead class="table-light"><tr><th scope="col">Row</th><th scope="col">Item</th><th scope="col">Category</th><th scope="col" class="text-end">Variants</th></tr></thead>
                                    <tbody>
                                        @foreach ($summary['preview'] as $item)
                                            <tr wire:key="new-{{ $item['line'] }}">
                                                <td>{{ $item['line'] }}</td><td>{{ $item['name'] }}</td><td>{{ $item['category'] }}</td><td class="text-end">{{ $item['variants'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($summary['priceUpdates'])
                            <h6 class="fw-semibold">Price updates</h6>
                            <div class="table-responsive mb-4" style="max-height: 16rem">
                                <table class="table table-sm align-middle mb-0 fs-13">
                                    <thead class="table-light"><tr><th scope="col">Row</th><th scope="col">Item</th><th scope="col">SKU</th><th scope="col">Changes</th></tr></thead>
                                    <tbody>
                                        @foreach ($summary['priceUpdates'] as $update)
                                            <tr wire:key="update-{{ $update['line'] }}">
                                                <td>{{ $update['line'] }}</td><td>{{ $update['name'] }}</td><td class="font-monospace">{{ $update['sku'] }}</td><td>{{ implode(', ', $update['fields']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div class="hstack gap-2 justify-content-end">
                            <button type="button" class="btn btn-light" wire:click="startOver">Start over</button>
                            <button type="button" class="btn btn-primary" wire:click="runImport" wire:loading.attr="disabled" wire:target="runImport"
                                    @disabled($summary['creates'] + $summary['updates'] === 0)>
                                <span wire:loading wire:target="runImport" class="spinner-border spinner-border-sm me-1" role="status"></span>
                                Import {{ $summary['creates'] }} {{ Str::plural('item', $summary['creates']) }}@if ($summary['updates']) and {{ $summary['updates'] }} price {{ Str::plural('update', $summary['updates']) }}@endif
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
