{{--
    Page title with breadcrumbs and an optional actions area.

    <x-page-header title="Products" :breadcrumbs="['Dashboard' => route('…'), 'Products' => null]">
        <x-slot:actions>
            <a href="…" wire:navigate class="btn btn-sm btn-primary">Add product</a>
        </x-slot:actions>
    </x-page-header>
--}}
@props(['title', 'breadcrumbs' => []])

<div class="hstack flex-wrap gap-3 mb-4">
    <div class="flex-grow-1">
        <h4 class="mb-1 fw-semibold">{{ $title }}</h4>
        @if (count($breadcrumbs))
            <nav aria-label="Breadcrumb" class="d-print-none">
                <ol class="breadcrumb breadcrumb-arrow mb-0">
                    @foreach ($breadcrumbs as $label => $url)
                        @if ($url && ! $loop->last)
                            <li class="breadcrumb-item"><a href="{{ $url }}" wire:navigate>{{ $label }}</a></li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
    @isset($actions)
        <div class="d-flex my-xl-auto align-items-center flex-shrink-0 gap-2 d-print-none">
            {{ $actions }}
        </div>
    @endisset
</div>
