@if ($records->hasPages())
    <nav class="pager">
        @if ($records->previousPageUrl())<a href="{{ $records->previousPageUrl() }}">{{ __('admin.previous') }}</a>@endif
        @if ($records->nextPageUrl())<a href="{{ $records->nextPageUrl() }}">{{ __('admin.next') }}</a>@endif
    </nav>
@endif
