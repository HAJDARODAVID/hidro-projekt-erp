<div class="px-2">
    @php $km = fn ($value) => $value === NULL ? '—' : number_format($value, 0, ',', '.'); @endphp

    <x-ui.card :border=FALSE :noBodyPadding=TRUE loading="showMore">
        <div class="d-flex flex-wrap gap-2 mb-2 small">
            <div class="border px-2 py-1">{{ translator('Entries') }}: <b>{{ $log['total'] }}</b></div>
            <div class="border px-2 py-1">{{ translator('Driven this year') }}: <b>{{ $km($log['distanceThisYear']) }} km</b></div>
            @if ($log['suspicious'] > 0)
                <div class="border px-2 py-1 text-danger" title="{{ translator('End lower than start, a value missing or more than') }} {{ $km($suspicious) }} km">
                    <i class="bi bi-exclamation-triangle"></i> {{ translator('Suspicious entries') }}: <b>{{ $log['suspicious'] }}</b>
                </div>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle small mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ translator('Date') }}</th>
                        <th>{{ translator('Construction site') }}</th>
                        <th class="text-end">{{ translator('Start (km)') }}</th>
                        <th class="text-end">{{ translator('End (km)') }}</th>
                        <th class="text-end">{{ translator('Distance (km)') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($log['entries'] as $entry)
                        <tr wire:key="vml-{{ $entry['id'] }}" @class(['table-danger' => $entry['suspicious']])>
                            <td class="text-nowrap">{{ $entry['date']?->format('d.m.Y') ?? '—' }}</td>
                            <td>{{ $entry['site'] ?? '—' }}</td>
                            <td class="text-end">{{ $km($entry['start']) }}</td>
                            <td class="text-end">{{ $km($entry['end']) }}</td>
                            <td class="text-end fw-semibold">
                                @if ($entry['suspicious']) <i class="bi bi-exclamation-triangle text-danger" title="{{ translator('Suspicious entry') }}"></i> @endif
                                {{ $km($entry['distance']) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3"><i>{{ translator('No mileage entries yet.') }}</i></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (count($log['entries']) < $log['total'])
            <div class="d-flex justify-content-center mt-2">
                <x-ui.btn type="lig.sm" icon="chevron-down" text="{{ translator('Show more') }} ({{ count($log['entries']) }} / {{ $log['total'] }})" action="showMore" />
            </div>
        @endif
    </x-ui.card>
</div>
