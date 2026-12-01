{{--
    State badge of a vehicle entry / deadline (GetVehicleRecordsService looks), the same colours as the certificates.
    $look: valid | due-soon | expired | open | progress | info | replaced, $text: the label
--}}
@php
    $style = [
        'valid'    => ['bg-success', 'check-circle'],
        'due-soon' => ['bg-warning text-dark', 'exclamation-triangle'],
        'expired'  => ['bg-danger', 'x-circle'],
        'open'     => ['bg-warning text-dark', 'circle'],
        'progress' => ['bg-primary', 'hourglass-split'],
        'info'     => ['bg-secondary', 'info-circle'],
        'replaced' => ['bg-light text-muted border', 'arrow-repeat'],
    ][$look ?? 'info'] ?? ['bg-secondary', 'info-circle'];
@endphp
<span class="badge {{ $style[0] }} no-border-radius text-nowrap"><i class="bi bi-{{ $style[1] }}"></i> {{ $text }}</span>
