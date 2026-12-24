<x-admin-layout :title="__('admin.dashboard')">
    <ul class="list">
        @foreach ($stages as $stage)
            <li class="row">
                <span class="row-main">{{ $stage->label() }}</span>
                <span class="row-side">{{ $counts[$stage->value] ?? 0 }}</span>
            </li>
        @endforeach
    </ul>
</x-admin-layout>
