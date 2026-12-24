@props(['status'])
<span {{ $attributes->class(['badge', "status-{$status->id}"]) }}>{{ $status->t('name') }}</span>
