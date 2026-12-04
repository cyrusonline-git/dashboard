@extends('layouts.app')
@section('titel', 'Werkplaatsbord')
@section('main_klasse', 'breed')
@push('head')
    @include('werkplaats._stijl')
    <style>
        body:has(.wb) { background: #f5f5f7; }
        body:has(.wb) .kop { background: rgba(255,255,255,.72); -webkit-backdrop-filter: saturate(180%) blur(20px); backdrop-filter: saturate(180%) blur(20px); border-bottom-color: transparent; box-shadow: 0 1px 0 rgba(60,60,67,.14); }
        .wb-boven { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.1rem; }
        .wb-titel { font-size: clamp(1.9rem, 3.2vw, 2.4rem); font-weight: 700; letter-spacing: -.028em; line-height: 1.08; margin: .25rem 0 .3rem; }
        .wb-subtitel { color: #6e6e73; font-size: 1rem; margin: 0; max-width: 54rem; }
        .wb-tv { background: #fff; border-radius: 14px; padding: .8rem 1rem; margin-bottom: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; font-size: .9rem; }
        
    </style>
@endpush
@section('inhoud')
@unless(\App\Services\Rollen::alleenWerkplaats())
@include('voorraad._nav')
@endunless
<div class="wb">
    <div class="wb-boven">
        <div>
            <h1 class="wb-titel">Werkplaatsbord</h1>
            <p class="wb-subtitel">Wat de werkplaats moet nakijken voor de aankomende orders, per contract op leverdatum. Geen machinenummers: per subgroep het aantal. {{ $magToewijzen ? 'Wijs rechts per subgroep een monteur toe.' : '' }}</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if($magNakijken)<a href="{{ route('werkplaats.mijn') }}" class="wb-knop oranje"><i class="bi bi-person-gear"></i>Mijn werk</a>@endif
            @if($schermUrl)<a href="{{ $schermUrl }}" target="_blank" rel="noopener" class="wb-knop"><i class="bi bi-tv"></i>TV-scherm openen</a>@endif
        </div>
    </div>

    @if($magToewijzen)
        <div class="wb-tv">
            <i class="bi bi-tv" style="font-size:1.2rem;color:#ff6600"></i>
            @if($schermUrl)
                <div style="flex:1;min-width:16rem">
                    <div style="font-size:.8rem;color:#6e6e73;font-weight:600">TV-LINK · tik dit in de browser van de TV (geen login nodig)</div>
                    <div id="wbLink" style="font-size:1.5rem;font-weight:700;letter-spacing:-.01em;user-select:all;font-variant-numeric:tabular-nums">{{ $schermUrl }}</div>
                </div>
                <a href="{{ $schermUrl }}" target="_blank" rel="noopener" class="wb-knop oranje"><i class="bi bi-box-arrow-up-right"></i>Openen</a>
                <button type="button" class="wb-knop" onclick="navigator.clipboard.writeText(document.getElementById('wbLink').textContent).then(()=>{this.innerHTML='<i class=&quot;bi bi-check-lg&quot;></i>Gekopieerd'})"><i class="bi bi-clipboard"></i>Kopiëren</button>
                <form method="post" action="{{ route('werkplaats.sleutel') }}" class="m-0" onsubmit="return confirm('Nieuwe TV-link maken? De oude link werkt dan niet meer.')">@csrf<button class="wb-knop"><i class="bi bi-arrow-repeat"></i>Nieuwe link</button></form>
            @else
                <span>Nog geen TV-link. Maak er een aan en open hem in de browser van de TV.</span>
                <form method="post" action="{{ route('werkplaats.sleutel') }}" class="m-0">@csrf<button class="wb-knop oranje"><i class="bi bi-plus-lg"></i>TV-link maken</button></form>
            @endif
            @if(!$monteurs)<span class="text-muted small w-100">Nog geen monteurs om toe te wijzen: een monteur verschijnt hier zodra hij één keer met de rol Werkplaats in het dashboard is geweest.</span>@endif
        </div>
    @endif

    <div id="wbBord">@include('werkplaats._bord', ['tv' => false])</div>

    {{-- Controle: alle orders in de horizon met de verdeling (beschikbaar → onderhoud → reparatie → tekort), alleen depot {{ $b['depot'] }} --}}
    <details class="wb-controle">
        <summary>Controle: alle orders komende {{ $b['horizon'] }} dagen ({{ count($b['controle']) }} regels)<span>zo is per regel gerekend: eerst beschikbaar in {{ $b['depot'] }}, dan onderhoud, dan reparatie; andere depots tellen niet mee</span></summary>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Leverdatum</th><th>Contract</th><th>Klant</th><th>Subgroep</th><th>Omschrijving</th><th class="r">Nodig</th><th class="r">Direct te picken</th><th class="r">Uit onderhoud</th><th class="r">Uit reparatie</th><th class="r">Tekort</th></tr></thead>
                <tbody>
                @forelse($b['controle'] as $x)
                    <tr class="{{ $x['onderhoud'] + $x['reparatie'] > 0 ? 'wp' : ($x['tekort'] > 0 ? 'te' : '') }}">
                        <td>{{ $x['leverdatum'] ? dmy($x['leverdatum']) : '—' }}</td>
                        <td>{{ $x['contract_number'] }}@if($x['offerte']) <span class="wb-chip" style="font-size:.8em;padding:.05em .5em">offerte</span>@endif</td>
                        <td>{{ $x['klant'] }}</td>
                        <td>{{ $x['subgroep'] }}</td>
                        <td>{{ $x['omschrijving'] }}</td>
                        <td class="r">{{ $x['nodig'] }}</td>
                        <td class="r {{ $x['beschikbaar'] ? '' : 'nul' }}">{{ $x['beschikbaar'] }}</td>
                        <td class="r {{ $x['onderhoud'] ? '' : 'nul' }}">{{ $x['onderhoud'] }}</td>
                        <td class="r {{ $x['reparatie'] ? '' : 'nul' }}">{{ $x['reparatie'] }}</td>
                        <td class="r {{ $x['tekort'] ? '' : 'nul' }}">{{ $x['tekort'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:#8e8e93;padding:1.2em">Geen open orders in deze periode.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </details>
</div>
@endsection
@push('scripts')
<script>
// Elke 60 s verversen (niet terwijl iemand een monteur kiest)
setInterval(function () {
    if (document.activeElement && document.activeElement.tagName === 'SELECT') return;
    fetch(@json(route('werkplaats.data')), { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) throw 0; return r.text(); })
        .then(function (html) { document.getElementById('wbBord').innerHTML = html; }).catch(function () {});
}, 60000);
</script>
@endpush
