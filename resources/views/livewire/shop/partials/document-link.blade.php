{{-- A document's number, linked when the user may open it (App\Support\DocumentLinks). --}}
@if ($document && isset($document->number))
    @php
        $documentUrl = \App\Support\DocumentLinks::url($document);
    @endphp
    @if ($documentUrl)
        <a href="{{ $documentUrl }}" wire:navigate class="ms-1">{{ $document->number }}</a>
    @else
        <span class="ms-1">{{ $document->number }}</span>
    @endif
@endif
