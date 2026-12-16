@extends('layouts.app')
@section('titel', 'Voorraadcheck '.$nr)
@section('main_klasse', 'breed')
@section('inhoud')
@include('voorraad._nav')
@php $kop = collect($c['kop'] ?? []); @endphp
@php $depots = $c['depots'] ?? []; @endphp
@php $eigen = $c['eigen_depot']; @endphp
@php $eigenNaam = $depots[$eigen]['naam'] ?? 'depot '.$eigen; @endphp
<div class="page-header">
    <div>
        <h1><span class="text-muted fw-normal">{{ ($c['soort'] ?? 'contract') === 'project' ? 'Project' : 'Contract' }}</span> {{ $nr }}
            @if($kop->contains('is_offerte', true)) <span class="soort-badge soort-offerte align-middle">offerte</span> @endif
        </h1>
        <p class="mb-0">
            {{ $kop->pluck('customer_name')->filter()->unique()->implode(', ') ?: 'Klant onbekend' }}
            @if($kop->count() === 1 && $kop[0]['aflevering']) · {{ $kop[0]['aflevering'] }} @endif
            @if($kop->pluck('leverdatum')->filter()->min()) · levering <strong>{{ dmy($kop->pluck('leverdatum')->filter()->min()) }}</strong> @endif
            @if($kop->pluck('verhuurdatum')->filter()->min()) · start huur {{ dmy($kop->pluck('verhuurdatum')->filter()->min()) }} @endif
            @if(($c['soort'] ?? '') === 'project') · {{ count($c['contracten']) }} contracten @elseif(!empty($c['project_number'])) · project <a href="{{ route('voorraad.show', $c['project_number']) }}">{{ $c['project_number'] }}</a> @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        @if(($c['soort'] ?? '') !== 'project')<a href="{{ route('planning.show', $nr) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-truck me-1"></i>Orderdetail</a>@endif
        <a href="{{ route('voorraad.werkplaatslijst', $nr) }}?{{ http_build_query($opties) }}" class="btn btn-sm btn-success" title="Excel voor de werkplaats: welke machines in onderhoud/reparatie bij {{ $eigenNaam }} nagekeken moeten worden, op prio (leverdatum)"><i class="bi bi-file-earmark-excel me-1"></i>Werkplaatslijst (Excel)</a>
        <a href="{{ route('voorraad') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Ander nummer</a>
    </div>
</div>

@foreach($c['waarschuwingen'] ?? [] as $w)<div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>{{ $w }}</div>@endforeach
@if(!empty($c['melding']))<div class="alert {{ empty($c['gevonden']) ? 'alert-danger' : 'alert-info' }}"><i class="bi bi-info-circle me-1"></i>{{ $c['melding'] }}</div>@endif

@if(!empty($c['gevonden']))
    {{-- Kerncijfers --}}
    <div class="row g-2 mb-3">
        @php
        $tegels = [
            ['Nog niet toegekend', $totaal['nodig'], 'bi-boxes', '#455a64', ($c['telling']['stuks_toegekend_of_geleverd'] ?? 0).' st al toegekend of geleverd'],
            // Volgorde (Wim 04-12-2026): direct te picken → in onderhoud → ander depot → nergens beschikbaar
            ['Direct te picken', $totaal['uit_eigen'] - $totaal['uit_onderhoud'], 'bi-house-check', '#2e7d32', 'beschikbaar in '.$eigenNaam],
            ['In onderhoud', $totaal['uit_onderhoud'], 'bi-wrench', '#78909c', 'werkplaats nakijken ('.$eigenNaam.')'],
            ['Ander depot', $totaal['toegezegd'] + $totaal['wacht'] + max(0, $totaal['nog'] - $totaal['tekort']), 'bi-truck', '#f9a825', $totaal['toegezegd'].' toegezegd · '.$totaal['wacht'].' wacht · '.max(0, $totaal['nog'] - $totaal['tekort']).' aan te vragen'],
            ['Nergens beschikbaar', $totaal['tekort'], 'bi-x-octagon', $totaal['tekort'] ? '#c62828' : ($totaal['nog'] ? '#90a4ae' : '#2e7d32'), $totaal['nog'] ? ($totaal['tekort'] ? 'inkopen of later leveren' : 'niets tekort, wel nog aanvragen') : 'order compleet'],
        ];
        @endphp
        @foreach($tegels as [$label, $waarde, $icoon, $kleur, $sub])
            <div class="col-6 col-lg"><div class="card kpi-tile"><div class="kpi-body"><div class="kpi-icon" style="background:{{ $kleur }}"><i class="bi {{ $icoon }}"></i></div><div><div class="kpi-value">{{ $waarde }}</div><div class="kpi-label">{{ $label }}<br><span class="text-muted">{{ $sub }}</span></div></div></div></div></div>
        @endforeach
    </div>

    {{-- Instellingen van de berekening --}}
    <form method="get" class="d-flex flex-wrap gap-3 align-items-center small mb-2 text-muted">
        <span><i class="bi bi-sliders me-1"></i>Reserveringen meetellen t/m</span>
        <select name="horizon" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            @foreach([7, 14, 21, 28, 42, 60] as $h)<option value="{{ $h }}" @selected((int) $opties['horizon'] === $h)>{{ $h }} dagen</option>@endforeach
        </select>
        <label class="form-check mb-0"><input type="hidden" name="offertes" value="0"><input class="form-check-input" type="checkbox" name="offertes" value="1" @checked($opties['offertes'] === '1') onchange="this.form.submit()"> offertes houden voorraad vast</label>
        <label class="form-check mb-0"><input type="hidden" name="onderhoud" value="0"><input class="form-check-input" type="checkbox" name="onderhoud" value="1" @checked($opties['onderhoud'] === '1') onchange="this.form.submit()"> eerst werkplaats: "in onderhoud" vóór aanvragen elders</label>
        <span class="ms-auto">Vloot: {{ !empty($c['stand']['vloot']) ? \Carbon\Carbon::parse($c['stand']['vloot'])->format('d-m H:i') : '—' }} · 3.4: {{ !empty($c['stand']['contractregels']) ? \Carbon\Carbon::parse($c['stand']['contractregels'])->format('d-m H:i') : '—' }} · 8.A: {{ !empty($c['stand']['toegekend']) ? \Carbon\Carbon::parse($c['stand']['toegekend'])->format('d-m H:i') : '—' }}</span>
    </form>

    {{-- Project: per contract, op volgorde van leverdatum (Wim 02-12-2026) --}}
    @if(!empty($perContract))
    @php
        $statusLabel = [
            'tekort' => ['danger', 'bi-x-octagon', 'tekort'],
            'aanvragen' => ['warning', 'bi-envelope', 'nog aanvragen'],
            'wacht' => ['info', 'bi-hourglass-split', 'wacht op reactie'],
            'werkplaats' => ['secondary', 'bi-wrench', 'werkplaats nakijken'],
            'geregeld' => ['success', 'bi-check-circle', 'geregeld'],
            'toegekend' => ['secondary', 'bi-check2-all', 'alles toegekend'],
        ];
        $deelLabel = [
            'eigen' => ['pc-eigen', 'direct te picken'],
            'onderhoud' => ['pc-onderhoud', 'in onderhoud (werkplaats)'],
            'toegezegd' => ['pc-toegezegd', 'toegezegd'],
            'wacht' => ['pc-wacht', 'wacht op reactie'],
            'aanvragen' => ['pc-aanvragen', 'aan te vragen'],
            'tekort' => ['pc-tekort', 'nergens beschikbaar'],
        ];
    @endphp
    <style>
        .pc-contract { border-left: 4px solid #cfd8dc; }
        .pc-contract.st-tekort { border-left-color: #c62828; }
        .pc-contract.st-aanvragen { border-left-color: #ef6c00; }
        .pc-contract.st-wacht { border-left-color: #0288d1; }
        .pc-contract.st-geregeld { border-left-color: #2e7d32; }
        .pc-contract.st-werkplaats { border-left-color: #90a4ae; }
        .pc-datum { min-width: 7.5rem; }
        .pc-datum .dag { font-size: 1.05rem; font-weight: 700; line-height: 1.1; }
        .pc-datum .rel { font-size: .78rem; }
        .pc-deel { display: inline-block; font-size: .75rem; font-weight: 600; padding: .1rem .45rem; border-radius: 999px; margin: 0 .2rem .15rem 0; white-space: nowrap; }
        .pc-eigen { background: #e8f5e9; color: #1b5e20; }
        .pc-toegezegd { background: #e0f2f1; color: #00695c; }
        .pc-wacht { background: #e1f5fe; color: #01579b; }
        .pc-aanvragen { background: #fff6d1; color: #7a5b00; }
        .pc-tekort { background: #ffebee; color: #b71c1c; }
        .pc-onderhoud { background: #eceff1; color: #455a64; }
        .pc-info { display: inline-block; font-size: .75rem; color: #6b7280; margin-left: .2rem; white-space: nowrap; }
        .pc-te-laat { color: #c62828; font-weight: 600; }
    </style>
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            @if(($c['soort'] ?? '') === 'project')
                <span><i class="bi bi-calendar3 me-2 text-boels"></i>Per contract <span class="text-muted fw-normal small">op volgorde van leverdatum. De voorraad gaat eerst naar wat het eerst geleverd moet worden.</span></span>
            @else
                <span><i class="bi bi-calendar3 me-2 text-boels"></i>Contract <span class="text-muted fw-normal small">per regel: direct te picken, uit onderhoud, ander depot of nergens beschikbaar.</span></span>
            @endif
            <span class="small">
                @foreach($deelLabel as [$kl, $txt])
                    <span class="pc-deel {{ $kl }}">{{ $txt }}</span>
                @endforeach
            </span>
        </div>
        <div class="list-group list-group-flush">
            @foreach($perContract as $pc)
                @php
                    $st = $statusLabel[$pc['status']];
                    $stAantal = $pc['status'] === 'tekort' ? ': '.$pc['tekort'].' st' : ($pc['status'] === 'aanvragen' ? ': '.$pc['aanvragen'].' st' : ($pc['status'] === 'werkplaats' ? ': '.$pc['onderhoud'].' st' : ''));
                @endphp
                <div class="list-group-item pc-contract st-{{ $pc['status'] }} py-3">
                    <div class="d-flex flex-wrap gap-3 align-items-start">
                        <div class="pc-datum">
                            <div class="dag">{{ $pc['leverdatum'] ? dmy($pc['leverdatum']) : '—' }}</div>
                            <div class="rel {{ ($pc['dagen'] ?? 1) < 0 ? 'pc-te-laat' : 'text-muted' }}">{{ $pc['wanneer'] }}</div>
                        </div>
                        <div class="flex-grow-1" style="min-width:16rem">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ route('voorraad.show', $pc['contract_number']) }}" class="fw-bold text-decoration-none" title="Voorraadcheck van alleen dit contract">{{ $pc['contract_number'] }}</a>
                                @if($pc['is_offerte'])
                                    <span class="soort-badge soort-offerte">offerte</span>
                                @endif
                                <span class="badge bg-{{ $st[0] }} {{ in_array($st[0], ['warning', 'info']) ? 'text-dark' : '' }}"><i class="bi {{ $st[1] }} me-1"></i>{{ $st[2] }}{{ $stAantal }}</span>
                                @if($pc['gepickt'])
                                    <span class="small text-muted">{{ $pc['gepickt'] }}</span>
                                @endif
                                <a href="{{ route('planning.show', $pc['contract_number']) }}" class="small ms-auto text-decoration-none"><i class="bi bi-truck me-1"></i>orderdetail</a>
                            </div>
                            <div class="small text-muted">{{ trim(($pc['klant'] ?? '').($pc['aflevering'] ? ' · '.$pc['aflevering'] : '')) }}</div>
                            @if($pc['regels'])
                                <table class="table table-sm align-middle mb-0 mt-2">
                                    <tbody>
                                    @foreach($pc['regels'] as $l)
                                        <tr>
                                            <td style="width:45%"><code>{{ $l['subgroep'] }}</code> {{ $l['omschrijving'] }}</td>
                                            <td class="text-end fw-semibold text-nowrap" style="width:4.5rem">{{ $l['nodig'] }}×</td>
                                            <td class="text-nowrap small text-muted" style="width:6.5rem">{{ $l['leverdatum'] && $l['leverdatum'] !== $pc['leverdatum'] ? dmy($l['leverdatum']) : '' }}</td>
                                            <td>
                                                @foreach($l['verdeling'] as $soort => $n)
                                                    <span class="pc-deel {{ $deelLabel[$soort][0] }}">{{ $n }} {{ $deelLabel[$soort][1] }}</span>
                                                    @if($soort === 'aanvragen' && !empty($l['aanvragen_bij']))
                                                        <span class="small text-nowrap me-1">bij
                                                            @foreach($l['aanvragen_bij'] as $d => $x)
                                                                <a href="{{ route('voorraad.nieuw', [$nr, $d]) }}?{{ http_build_query($opties) }}" class="badge bg-light text-dark border text-decoration-none" title="Aanvraag maken bij {{ $depots[$d]['naam'] ?? 'depot '.$d }}">{{ $depots[$d]['naam'] ?? $d }}: {{ $x }}</a>
                                                            @endforeach
                                                        </span>
                                                    @endif
                                                @endforeach
                                                @if(!empty($l['onderhoud_eigen']) && $opties['onderhoud'] !== '1')
                                                    <span class="pc-info" title="Telt nu niet mee. Zet bovenaan &quot;eerst werkplaats&quot; aan om ze mee te rekenen."><i class="bi bi-wrench me-1"></i>{{ $l['onderhoud_eigen'] }} in onderhoud bij {{ $eigenNaam }} (telt niet mee)</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="small text-muted mt-1"><i class="bi bi-check2-all me-1"></i>Alle huurregels van dit contract zijn al toegekend of geleverd.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Order compleet? per subgroep --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-clipboard-check me-2 text-boels"></i>{{ ($c['soort'] ?? '') === 'project' ? 'Totaal per subgroep' : 'Per subgroep' }} <span class="text-muted fw-normal small">{{ ($c['soort'] ?? '') === 'project' ? 'alle contracten van het project samen; hier en hieronder maak je de aanvragen' : 'alleen regels die nog niet toegekend zijn; hier en hieronder maak je de aanvragen' }}</span></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Subgroep</th><th class="text-end">Nodig</th><th>{{ $eigenNaam }}</th><th class="text-end">Direct te picken</th><th class="text-end">Onderhoud</th><th class="text-end">Toegezegd</th><th class="text-end">Wacht</th><th class="text-end">Nog te regelen</th><th>Advies: aanvragen bij</th></tr></thead>
                <tbody>
                @forelse($rijen as $r)
                    @php $rijKleur = $r['nog_te_regelen'] === 0 ? 'table-success' : ($r['tekort'] > 0 && empty($r['advies']) ? 'table-danger' : ''); @endphp
                    <tr class="{{ $rijKleur }}">
                        <td><code>{{ $r['subgroep'] }}</code> {{ $r['omschrijving'] }}
                            @if(!$r['in_vloot'])<div class="small text-danger">niet in de vlootvoorraad</div>@endif
                            @if(count($r['contracten'] ?? []) > 1)<div class="small text-muted">{{ count($r['contracten']) }} contracten</div>@endif
                        </td>
                        <td class="text-end fw-semibold">{{ $r['nodig'] }}</td>
                        <td class="small">
                            <span class="fw-semibold {{ $r['eigen']['beschikbaar'] - $r['eigen']['gereserveerd'] > 0 ? 'text-success' : 'text-muted' }}">{{ max(0, $r['eigen']['beschikbaar'] - $r['eigen']['gereserveerd']) }} vrij</span>
                            <span class="text-muted">van {{ $r['eigen']['beschikbaar'] }} beschikbaar</span>
                            @if($r['eigen']['gereserveerd'])
                                <span class="text-muted" title="{{ collect($r['reserveringen'])->map(fn($x) => $x['contract_number'].($x['offerte'] ? ' (offerte)' : '').' '.$x['klant'].': '.$x['aantal'].' st op '.dmy($x['datum']))->implode("\n") }}" style="cursor:help;border-bottom:1px dotted">· {{ $r['eigen']['gereserveerd'] }} gereserveerd</span>

                            @endif
                            @if(!empty($r['eigen']['vast_contract']))<div class="text-muted" title="Staan in de vlootexport op Beschikbaar, maar hangen al als machinenummer aan een ander contract (gepickt/toegewezen, nog niet geleverd)">+ {{ $r['eigen']['vast_contract'] }} al aan een ander contract gekoppeld</div>@endif
                            @if($r['eigen']['onderhoud'])<div class="text-muted">{{ $r['eigen']['onderhoud'] }} in onderhoud</div>@endif
                            @if($r['eigen']['onderweg'])<div class="text-muted">{{ $r['eigen']['onderweg'] }} onderweg</div>@endif
                        </td>
                        <td class="text-end {{ $r['uit_eigen'] - $r['uit_eigen_onderhoud'] ? 'text-success fw-semibold' : 'text-muted' }}">{{ ($r['uit_eigen'] - $r['uit_eigen_onderhoud']) ?: '—' }}</td>
                        <td class="text-end {{ $r['uit_eigen_onderhoud'] ? 'fw-semibold' : 'text-muted' }}" style="{{ $r['uit_eigen_onderhoud'] ? 'color:#546e7a' : '' }}">{{ $r['uit_eigen_onderhoud'] ?: '—' }}</td>
                        <td class="text-end {{ $r['toegezegd'] ? 'text-success fw-semibold' : 'text-muted' }}">{{ $r['toegezegd'] ?: '—' }}</td>
                        <td class="text-end {{ $r['wacht'] ? 'text-warning fw-semibold' : 'text-muted' }}">{{ $r['wacht'] ?: '—' }}</td>
                        <td class="text-end fw-bold {{ $r['nog_te_regelen'] ? 'text-danger' : 'text-success' }}">{{ $r['nog_te_regelen'] ?: '✓' }}</td>
                        <td class="small">
                            @if($r['nog_te_regelen'] > 0)
                                @foreach($r['advies'] as $d => $n)
                                    <a href="{{ route('voorraad.nieuw', [$nr, $d]) }}?{{ http_build_query($opties) }}" class="badge bg-light text-dark border text-decoration-none me-1" title="Aanvraag maken bij {{ $depots[$d]['naam'] ?? 'depot '.$d }}">{{ $depots[$d]['naam'] ?? $d }}: {{ $n }}@if(!empty($r['advies_onderhoud'][$d])) <span class="text-muted">({{ $r['advies_onderhoud'][$d] }} onderh.)</span>@endif</a>
                                @endforeach
                                @if($r['tekort'] > 0)<span class="badge bg-danger">{{ $r['tekort'] }} nergens beschikbaar</span>@endif
                            @elseif($r['nodig'] > 0)
                                <span class="text-success"><i class="bi bi-check-circle"></i> geregeld</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Niets te zoeken: alle huurregels zijn toegekend.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Per collega-depot: aanvraag maken --}}
    @if($perDepot->isNotEmpty())
    <h2 class="h6 fw-bold mt-4 mb-2"><i class="bi bi-geo-alt me-1 text-boels"></i>Aanvragen bij collega-depots</h2>
    <div class="row g-3 mb-3">
        @foreach($perDepot as $d)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 {{ $d['voorstel'] ? '' : 'opacity-75' }}">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>{{ $d['naam'] ?? 'Depot '.$d['depot'] }} <span class="text-muted fw-normal small">{{ $d['depot'] }}</span></span>
                        <span class="badge bg-boels">{{ $d['voorstel'] }} st</span>
                    </div>
                    <ul class="list-group list-group-flush small">
                        @foreach($d['regels'] as $x)
                            <li class="list-group-item d-flex justify-content-between">
                                <span><strong>{{ $x['voorstel'] }}×</strong> <code>{{ $x['subgroep'] }}</code> {{ \Illuminate\Support\Str::limit($x['omschrijving'], 38) }}</span>
                                <span class="text-muted text-nowrap">{{ $x['vrij_beschikbaar'] }} vrij @if($x['al_aangevraagd'])· {{ $x['al_aangevraagd'] }} al aangevraagd @endif</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-body py-2">
                        @if(!$d['email'])<div class="small text-warning mb-1"><i class="bi bi-exclamation-triangle"></i> Geen e-mailadres in CORE. Vul het in het formulier in.</div>@endif
                        @if(\App\Services\Rollen::magAanvragen())
                            <a href="{{ route('voorraad.nieuw', [$nr, $d['depot']]) }}?{{ http_build_query($opties) }}" class="btn btn-sm {{ $d['voorstel'] ? 'btn-boels' : 'btn-outline-secondary' }} w-100"><i class="bi bi-envelope me-1"></i>{{ $d['al_aangevraagd'] ? 'Nogmaals aanvragen' : 'Aanvraag maken' }}</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @endif
@endif

<div class="row g-3">
    {{-- Aanvragen voor dit nummer --}}
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-envelope-paper me-2 text-boels"></i>Aanvragen voor {{ $nr }}</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Depot</th><th class="text-end">Aantal</th><th>Status</th><th>Door</th><th>Wanneer</th></tr></thead>
                    <tbody>
                    @forelse($aanvragen as $a)
                        <tr>
                            <td><a href="{{ route('voorraad.aanvraag', $a) }}">{{ $a->depot_naam ?: 'depot '.$a->depot }}</a></td>
                            <td class="text-end">{{ $a->aantal }}@if($a->status === 'deels') <span class="small text-muted">({{ array_sum($a->toegezegdPerSubgroep()) }} toegezegd)</span>@endif</td>
                            <td><span class="badge bg-{{ $a->kleur() }} {{ in_array($a->kleur(), ['warning', 'light', 'info']) ? 'text-dark' : '' }}">{{ $a->label() }}</span>@if($a->gereageerd_door)<div class="small text-muted">{{ $a->gereageerd_door }}</div>@endif</td>
                            <td class="small">{{ $a->aanvrager_naam }}</td>
                            <td class="small">{{ $a->created_at->format('d-m H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-3">Nog niets aangevraagd.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    {{-- Transfers onderweg --}}
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-arrow-left-right me-2 text-boels"></i>Transfers naar {{ $eigenNaam }}</div>
            <div class="list-group list-group-flush small">
                @forelse(collect($c['transfers'] ?? [])->filter(fn($t) => !$t['delivery_date'] || $t['delivery_date'] >= now()->subDays(14)->toDateString())->take(15) as $t)
                    @php $pk = $t['total'] > 0 ? ($t['picked'] >= $t['total'] ? 'volledig' : ($t['picked'] > 0 ? 'deels' : 'niets')) : 'onbekend'; @endphp
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span><code>{{ $t['order_number'] }}</code> van <strong>{{ $t['van'] }}</strong><div class="text-muted">{{ dmy($t['delivery_date']) }}@if($t['reference']) · {{ $t['reference'] }}@endif</div></span>
                        <span class="pick {{ $pk }}">{{ $t['total'] ? $t['picked'].'/'.$t['total'].' gepickt' : 'geen regels' }}</span>
                    </div>
                @empty
                    <div class="list-group-item text-muted">Geen transfers naar dit depot in de 8.7.</div>
                @endforelse
            </div>
            <div class="card-footer small text-muted bg-white">De 8.7 kent transfers alleen per order (aantal gepickt), niet welke subgroepen erin zitten. Ze tellen daarom niet automatisch mee. Check bij een tekort of het al in een transfer zit.</div>
        </div>
    </div>
</div>
@endsection
