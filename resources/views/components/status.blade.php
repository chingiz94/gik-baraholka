@props(['status'])
<span {{ $attributes->class(['badge', 'status-'.$status->value]) }}>{{ $status->label() }}</span>
