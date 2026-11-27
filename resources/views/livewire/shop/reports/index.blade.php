<div>
    <x-page-header title="Reports" :breadcrumbs="[$currentShop->name => route('shop.dashboard'), 'Reports' => null]" />

    @foreach ($groups as $group => $reports)
        <h6 class="text-muted text-uppercase fs-12 fw-semibold mb-3 mt-2">{{ $group }}</h6>
        <div class="row g-4 mb-4">
            @foreach ($reports as $report)
                <div class="col-md-6 col-xl-4">
                    <a href="{{ $report['url'] }}" wire:navigate class="card card-h-100 text-reset mb-0 report-link">
                        <div class="card-body p-5 hstack gap-4 align-items-start">
                            <span class="avatar avatar-item rounded-2 bg-{{ $report['color'] }}-subtle text-{{ $report['color'] }} flex-shrink-0">
                                <i class="{{ $report['icon'] }} fs-18"></i>
                            </span>
                            <span>
                                <span class="d-block fw-semibold mb-1">{{ $report['title'] }}</span>
                                <span class="d-block fs-13 text-muted">{{ $report['text'] }}</span>
                            </span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
