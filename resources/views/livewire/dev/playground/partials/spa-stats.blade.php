{{-- Visible proof that wire:navigate isn't reloading the browser (counts come from spa.js). --}}
<div class="alert alert-primary d-flex flex-wrap gap-3 align-items-center" role="status" wire:ignore x-data="{ stats: window.BookDepot.stats }">
    <i class="ri-flashlight-line fs-4"></i>
    <div class="flex-grow-1">
        <strong>No-reload check:</strong>
        the browser last loaded a page at <span class="fw-semibold" x-text="stats.loadedAt.toLocaleTimeString()"></span>.
        Since then you've switched pages <span class="fw-semibold" x-text="stats.switches"></span>
        <span x-text="stats.switches === 1 ? 'time' : 'times'"></span> inside the app.
    </div>
</div>
