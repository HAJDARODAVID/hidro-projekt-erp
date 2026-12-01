<div class="px-2 mb-3">
    @php $money = fn ($value) => number_format((float) $value, 2, ',', '.') . ' €'; @endphp
    <div class="d-flex align-items-center gap-2 mt-1">
        <b>{{ translator('Costs') }}</b>
        <select class="form-select form-select-sm no-border-radius w-auto" wire:model.live="year" aria-label="{{ translator('Year') }}">
            @foreach ($years as $option) <option value="{{ $option }}">{{ $option }}</option> @endforeach
        </select>
    </div>
    <hr class="m-0 p-0 my-2">

    <div class="row g-2 mb-2">
        <div class="col-sm-6 col-xl-3">
            <div class="border px-3 py-2 h-100">
                <div class="small text-muted">{{ translator('Costs in') }} {{ $year }}</div>
                <div class="fs-5 fw-bold">{{ $money($costs['total']) }}</div>
                <div class="small text-muted">{{ $year }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="border px-3 py-2 h-100">
                <div class="small text-muted">{{ translator('Cost per km') }}</div>
                <div class="fs-5 fw-bold">{{ $distance ? number_format($costs['total'] / $distance, 2, ',', '.') . ' €' : '—' }}</div>
                <div class="small text-muted">{{ $distance ? $money($costs['total']) . ' / ' . number_format($distance, 0, ',', '.') . ' km' : translator('km known for this year only') }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="border px-3 py-2 h-100">
                <div class="small text-muted">{{ translator('Fuel in') }} {{ $year }}</div>
                <div class="fs-5 fw-bold">{{ $money($fuel['amount']) }}</div>
                <div class="small text-muted">{{ number_format($fuel['litres'], 1, ',', '.') }} L &middot; {{ $fuel['fills'] }} {{ translator('fills') }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="border px-3 py-2 h-100">
                <div class="small text-muted">{{ translator('Average consumption') }}</div>
                <div class="fs-5 fw-bold">{{ $fuel['consumption'] !== NULL ? number_format($fuel['consumption'], 1, ',', '.') . ' L/100 km' : '—' }}</div>
                <div class="small text-muted">
                    @if ($norm && $fuel['consumption'] !== NULL)
                        @php $diff = ($fuel['consumption'] / $norm - 1) * 100; @endphp
                        <span @class(['text-danger fw-semibold' => $diff > 10])>{{ translator('norm') }} {{ number_format($norm, 1, ',', '.') }} &middot; {{ $diff >= 0 ? '+' : '' }}{{ number_format($diff, 0, ',', '.') }} %</span>
                    @else
                        {{ translator('needs two fills with km') }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (empty($costs['categories']))
        <div class="small text-muted">{{ translator('No costs in this year: the amounts of the fuel, service, deadline, damage and fine entries are added up here.') }}</div>
    @else
        <table class="table table-sm small mb-0">
            <tbody>
                @foreach ($costs['categories'] as $category)
                    <tr title="{{ $category['label'] }}: {{ $money($category['amount']) }} ({{ number_format($category['share'], 1, ',', '.') }} %)">
                        <td style="width: 30%">{{ $category['label'] }}</td>
                        <td class="align-middle">
                            <div class="bg-light" style="height: 10px">
                                <div class="bg-primary" style="height: 10px; min-width: 2px; width: {{ $maxShare > 0 ? round($category['share'] / $maxShare * 100, 1) : 0 }}%"></div>
                            </div>
                        </td>
                        <td class="text-end text-nowrap fw-semibold" style="width: 110px">{{ $money($category['amount']) }}</td>
                        <td class="text-end text-nowrap text-muted" style="width: 70px">{{ number_format($category['share'], 1, ',', '.') }} %</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="fw-bold">{{ translator('Total') }}</td>
                    <td class="text-muted">{{ translator('fines paid by the drivers are not counted') }}</td>
                    <td class="text-end text-nowrap fw-bold">{{ $money($costs['total']) }}</td>
                    <td class="text-end text-muted">100 %</td>
                </tr>
            </tbody>
        </table>
    @endif
</div>
