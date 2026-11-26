<div>
    <x-page-header :title="'Nested page '.$page" :breadcrumbs="['Playground' => route('dev.playground'), 'Nested menu' => null, 'Page '.$page => null]" />

    @include('livewire.dev.playground.partials.spa-stats')

    <div class="card">
        <div class="card-body">
            <p>
                This page sits inside the sidebar's “Nested menu” group. After navigating here, that group should be
                open and “Nested page {{ $page }}” highlighted.
            </p>
            <a href="{{ route('dev.playground.nested', $page === 'one' ? 'two' : 'one') }}" wire:navigate class="btn btn-primary">
                Go to nested page {{ $page === 'one' ? 'two' : 'one' }}
            </a>
        </div>
    </div>
</div>
