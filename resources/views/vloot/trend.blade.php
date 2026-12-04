@extends('layouts.app')
@section('titel', 'Vloottrend')
@section('main_klasse', 'breed')
@section('inhoud')
@include('voorraad._nav')
@php
    $s = $h['samenvatting'] ?? [];
    $depots = collect($h['depots'] ?? []);
    $subgroepen = collect($h['subgroepen'] ?? []);
    $depotNaam = $depot ? (($depots->firstWhere('depot', $depot)['naam'] ?? null) ?: 'depot '.$depot) : 'heel Industrial';
    $sorteer = match ($sort) {
        'bezetting' => $subgroepen->sortByDesc('bezetting'),
        'laag' => $subgroepen->sortBy('bezetting'),
        'beschikbaar' => $subgroepen->sortByDesc('beschikbaar'),
        default => $subgroepen,
    };
    $pct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, ',', '.').'%';
    $getal = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',');
    $kleur = fn ($v) => $v === null ? '#9e9e9e' : ($v >= 80 ? '#2e7d32' : ($v >= 60 ? '#ef6c00' : '#c62828'));
@endphp
<div class="page-header">
    <div>
        <h1>Vloottrend <span class="text-muted fw-normal fs-5">{{ $depotNaam }}</span></h1>
        <p>Bezetting van de vloot over tijd, uit alle uploads van de vlootvoorraad ("Items With Every Status"). {{ dmy($h['van'] ?? null) }} t/m {{ dmy($h['tot'] ?? null) }}.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <select name="depot" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Heel Industrial</option>
            @foreach($depots->sortBy('depot') as $d)
                <option value="{{ $d['depot'] }}" @selected($depot === $d['depot'])>{{ $d['depot'] }}{{ $d['naam'] ? ' · '.$d['naam'] : '' }}</option>
            @endforeach
        </select>
        <select name="dagen" class="form-select form-select-sm" onchange="this.form.submit()">
            @foreach([30 => '30 dagen', 90 => '3 maanden', 180 => '6 maanden', 365 => '1 jaar'] as $d => $l)
                <option value="{{ $d }}" @selected($dagen === $d)>{{ $l }}</option>
            @endforeach
        </select>
        <input type="hidden" name="q" value="{{ $q }}"><input type="hidden" name="sort" value="{{ $sort }}">
    </form>
</div>

@if(empty($h['dagreeks']))
    <div class="alert alert-warning">Nog geen vlootvoorraad in deze periode. Upload de vlootvoorraad in CORE (Beheer → Uploads Smartview → Vlootvoorraad).</div>
@else
<div class="row g-2 mb-3">
    @php
        $tegels = [
            ['Gemiddelde bezetting', $pct($s['gemiddeld'] ?? null), 'bi-speedometer2', '#FF6600', 'over '.count($h['dagreeks']).' dagen'],
            ['Hoogste', $pct($s['hoogste'] ?? null), 'bi-graph-up-arrow', '#2e7d32', 'beste dag'],
            ['Laagste', $pct($s['laagste'] ?? null), 'bi-graph-down-arrow', '#c62828', 'minste dag'],
            ['Vloot', number_format((float) ($s['vloot'] ?? 0), 0, ',', '.'), 'bi-boxes', '#455a64', 'machines (laatste dag)'],
        ];
    @endphp
    @foreach($tegels as [$label, $waarde, $icoon, $kl, $sub])
        <div class="col-6 col-xl-3"><div class="card kpi-tile"><div class="kpi-body"><div class="kpi-icon" style="background:{{ $kl }}"><i class="bi {{ $icoon }}"></i></div><div><div class="kpi-value">{{ $waarde }}</div><div class="kpi-label">{{ $label }}<br><span class="text-muted">{{ $sub }}</span></div></div></div></div></div>
    @endforeach
</div>

<div class="card mb-3">
    <div class="card-header">Bezetting en status per dag <span class="small text-muted fw-normal">gemiddelde van de uploads van die dag</span></div>
    <div class="card-body"><div style="height:300px"><canvas id="trendDag"></canvas></div></div>
</div>

@if(! $depot && $depots->isNotEmpty())
<div class="card mb-3">
    <div class="card-header">Gemiddelde bezetting per depot <span class="small text-muted fw-normal">klik voor de trend van dat depot</span></div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
        <thead><tr><th>Depot</th><th class="text-end">Machines</th><th style="width:45%">Gemiddelde bezetting</th></tr></thead>
        <tbody>
        @foreach($depots as $d)
            <tr onclick="location='{{ route('vloot.trend', ['depot' => $d['depot'], 'dagen' => $dagen]) }}'" style="cursor:pointer">
                <td><code>{{ $d['depot'] }}</code> {{ $d['naam'] }}</td>
                <td class="text-end">{{ number_format($d['totaal'], 0, ',', '.') }}</td>
                <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar" style="width:{{ $d['bezetting'] }}%;background:{{ $kleur($d['bezetting']) }}"></div></div><span class="fw-semibold" style="min-width:52px;text-align:right">{{ $pct($d['bezetting']) }}</span></div></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endif
@endif

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span>Bezetting per subgroep over de periode <span class="small text-muted fw-normal">hele Industrial-vloot{{ !empty($h['subgroepen_sinds']) ? ' · bijgehouden sinds '.dmy($h['subgroepen_sinds']) : '' }}</span></span>
        <form method="get" class="d-flex gap-2">
            <input type="hidden" name="depot" value="{{ $depot }}"><input type="hidden" name="dagen" value="{{ $dagen }}">
            <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Subgroep of omschrijving" style="width:220px">
            <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach(['totaal' => 'Grootste vloot', 'bezetting' => 'Hoogste bezetting', 'laag' => 'Laagste bezetting', 'beschikbaar' => 'Meeste beschikbaar'] as $k => $l)
                    <option value="{{ $k }}" @selected($sort === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </form>
    </div>
    @if($subgroepen->isEmpty())
        <div class="card-body text-muted small">Nog geen gegevens per subgroep in deze periode. Die worden vanaf nu bij elke upload van de vlootvoorraad bewaard; na een paar dagen ziet u hier de trend.</div>
    @else
    <div class="table-responsive"><table class="table table-sm table-hover mb-0 align-middle">
        <thead><tr><th>Subgroep</th><th class="text-end">Gem. aantal</th><th class="text-end">Gem. verhuurd</th><th class="text-end">Gem. beschikbaar</th><th class="text-end">Gem. onderhoud/rep.</th><th style="width:26%">Gemiddelde bezetting</th><th class="text-end">Laagste – hoogste</th><th class="text-end">Dagen</th></tr></thead>
        <tbody>
        @foreach($sorteer->take(200) as $g)
            <tr>
                <td><code>{{ $g['subgroep'] }}</code> {{ $g['omschrijving'] }}</td>
                <td class="text-end">{{ $getal($g['totaal']) }}</td>
                <td class="text-end">{{ $getal($g['verhuurd']) }}</td>
                <td class="text-end">{{ $getal($g['beschikbaar']) }}</td>
                <td class="text-end">{{ $getal($g['onderhoud']) }}</td>
                <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:8px"><div class="progress-bar" style="width:{{ $g['bezetting'] }}%;background:{{ $kleur($g['bezetting']) }}"></div></div><span class="fw-semibold" style="min-width:52px;text-align:right">{{ $pct($g['bezetting']) }}</span></div></td>
                <td class="text-end small text-muted">{{ $pct($g['min']) }} – {{ $pct($g['max']) }}</td>
                <td class="text-end small text-muted">{{ $g['dagen'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
@endsection

@push('scripts')
@if(!empty($h['dagreeks']))
<script src="{{ asset('js/chart.umd.min.js') }}"></script>
<script>
(() => {
    const reeks = @json($h['dagreeks']);
    const kl = { verhuurd: '#2e7d32', beschikbaar: '#1976d2', onderhoud: '#ef6c00', reparatie: '#c62828', onderweg: '#00897b' };
    const lbl = reeks.map(x => new Date(x.datum + 'T12:00').toLocaleDateString('nl-NL', { day: '2-digit', month: '2-digit' }));
    new Chart(document.getElementById('trendDag'), {
        data: { labels: lbl, datasets: [
            { type: 'line', label: 'Bezetting %', data: reeks.map(x => x.bezetting), borderColor: '#FF6600', backgroundColor: '#FF6600', yAxisID: 'pct', tension: .3, pointRadius: reeks.length > 60 ? 0 : 3 },
            ...Object.keys(kl).map(k => ({ type: 'bar', label: k, data: reeks.map(x => x[k]), backgroundColor: kl[k] + 'b3', stack: 's', yAxisID: 'n' })),
        ] },
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            scales: { n: { stacked: true, position: 'left', beginAtZero: true }, x: { stacked: true }, pct: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, ticks: { callback: v => v + '%' } } },
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } },
    });
})();
</script>
@endif
@endpush
