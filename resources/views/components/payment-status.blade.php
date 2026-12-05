@props(['status'])
<span class="badge bg-{{ $status->badge() }} bg-opacity-10 text-{{ $status->badge() }} border border-{{ $status->badge() }} border-opacity-25">
    {{ $status->label() }}
</span>
