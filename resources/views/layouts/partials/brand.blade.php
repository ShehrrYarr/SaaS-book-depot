{{--
    Text logo until the platform has a real one (see docs/PROJECT_BRIEF.md §6).
    Herozi's CSS shows .app-sidebar-logo-default normally and switches to
    .app-sidebar-logo-minimize when the sidebar collapses to icons.
--}}
<span class="app-sidebar-logo-default">
    <span class="hstack gap-2 align-items-center">
        <span class="avatar avatar-sm rounded-2 bg-primary text-white d-inline-flex align-items-center justify-content-center">
            <i class="ri-book-open-line fs-5"></i>
        </span>
        <span class="fw-bold fs-5 text-body">{{ config('app.name') }}</span>
    </span>
</span>
<span class="app-sidebar-logo-minimize">
    <span class="avatar avatar-sm rounded-2 bg-primary text-white d-inline-flex align-items-center justify-content-center">
        <i class="ri-book-open-line fs-5"></i>
    </span>
</span>
