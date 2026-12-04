{{-- Het werkplaatsbord zelf (TV en app). Vars: $b (Werkplaatsbord::bouw), $tv, $magToewijzen, $monteurs --}}
@php
    $k = $b['kpi'];
    $statusTekst = ['open' => 'nog niemand', 'toegewezen' => '', 'bezig' => 'bezig', 'klaar' => 'klaar'];
@endphp
<div class="wb-kpis">
    <div class="wb-kpi oranje"><div class="w">{{ $k['open'] }}</div><div class="l">nog na te kijken</div></div>
    <div class="wb-kpi blauw"><div class="w">{{ $k['bezig'] }}</div><div class="l">subgroepen bezig{{ $k['monteurs_bezig'] ? ' · '.$k['monteurs_bezig'].' monteur'.($k['monteurs_bezig'] === 1 ? '' : 's') : '' }}</div></div>
    <div class="wb-kpi groen"><div class="w">{{ max(0, $k['vandaag']) }}</div><div class="l">vandaag nagekeken</div></div>
    <div class="wb-kpi"><div class="w">{{ $k['contracten'] }}</div><div class="l">contracten komende {{ $b['horizon'] }} dagen</div></div>
    <div class="wb-kpi {{ $k['te_laat'] ? 'rood' : '' }}"><div class="w">{{ $k['te_laat'] }}</div><div class="l">contracten te laat</div></div>
</div>

@if(!$b['heeft_data'])
    <div class="wb-leeg"><div class="groot">Even geen gegevens</div>CORE is niet bereikbaar of er is nog geen reserverings- of vlootupload. Het bord probeert het zo opnieuw.</div>
@elseif(!$b['contracten'])
    <div class="wb-leeg"><div class="groot">Niets na te kijken</div>Alle aankomende orders van de komende {{ $b['horizon'] }} dagen kunnen uit de beschikbare voorraad.</div>
@else
<section>
    <div class="wb-kolomkop"><h2>Per contract</h2><span>op volgorde van leverdatum · alleen wat niet direct te picken is in {{ $b['depot'] }} en uit onderhoud/reparatie moet komen</span></div>
    <div class="wb-lijst" id="wbContracten">
        <div class="wb-lijstkop"><span>Aantal</span><span>Artikel</span><span>Nagekeken</span><span title="Totaal van deze subgroep voor alle orders t/m 7 dagen">7 dagen</span><span>Wie</span></div>
        @foreach($b['contracten'] as $c)
            <div class="wb-groep {{ $c['klaar'] ? 'klaar' : $c['urgentie'] }}">
                <div class="wb-groepkop">
                    <span class="wb-datum">{{ $c['leverdatum'] ? \Carbon\Carbon::parse($c['leverdatum'])->locale('nl')->isoFormat('dd D MMM') : '—' }}</span>
                    <span class="wb-wanneer">{{ $c['wanneer'] }}</span>
                    <span class="wb-klant">{{ $c['klant'] ?: 'Klant onbekend' }}@if($c['aflevering']) · {{ $c['aflevering'] }}@endif</span>
                    <span class="wb-contractnr">{{ $c['contract_number'] }}</span>
                    <span class="wb-groepteller">{{ $c['nagekeken'] }}<small> / {{ $c['werkplaats'] }} nagekeken</small></span>
                </div>
                @foreach($c['regels'] as $r)
                    <div class="wb-rij {{ $r['status'] }}">
                        <div class="wb-aantal">{{ $r['werkplaats'] }}<small>×</small></div>
                        <div class="wb-wat">
                            <span class="naam" title="{{ $r['omschrijving'] }}">{{ $r['omschrijving'] ?: $r['subgroep'] }}</span>
                            <span class="code">{{ $r['subgroep'] }}@if($r['reparatie']) · {{ $r['reparatie'] }} uit reparatie @endif</span>
                        </div>
                        <div class="wb-voortgangcel">
                            @if($r['werkplaats'] <= 12)
                                <span class="wb-pips" aria-label="{{ $r['nagekeken'] }} van {{ $r['werkplaats'] }} nagekeken">
                                    @for($i = 0; $i < $r['werkplaats']; $i++)
                                        <span class="wb-pip {{ $i < $r['nagekeken'] ? 'k' : '' }} {{ $i >= $r['onderhoud'] ? 'r' : '' }}"></span>
                                    @endfor
                                </span>
                            @else
                                <span class="wb-voortgang"><span style="width: {{ round(100 * $r['nagekeken'] / max(1, $r['werkplaats'])) }}%"></span></span>
                            @endif
                            <span class="tal">{{ $r['nagekeken'] }}/{{ $r['werkplaats'] }}</span>
                        </div>
                        <div class="wb-zeven"><span class="n">{{ $r['zeven_dagen'] ?: '—' }}</span></div>
                        <div class="wb-wie">
                            @if(!$tv && $magToewijzen && $r['status'] !== 'klaar')
                                <form method="post" action="{{ route('werkplaats.toewijzen') }}" class="m-0">
                                    @csrf
                                    <input type="hidden" name="subgroep" value="{{ $r['subgroep'] }}">
                                    <select name="core_user_id" class="wb-select" onchange="this.form.submit()" aria-label="Monteur voor {{ $r['omschrijving'] }}">
                                        <option value="">— niemand —</option>
                                        @foreach($monteurs as $m)
                                            <option value="{{ $m['core_user_id'] }}" @selected($r['wie'] === $m['naam'])>{{ $m['naam'] }}{{ $r['wie'] === $m['naam'] && $r['status'] === 'bezig' ? ' (bezig)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @elseif($r['status'] === 'klaar')
                                <span class="wb-chip klaar"><i class="bi bi-check-lg"></i>klaar</span>
                            @elseif($r['status'] === 'bezig')
                                <span class="wb-chip bezig"><span class="stip"></span>{{ $r['wie'] }}</span>
                            @elseif($r['status'] === 'toegewezen')
                                <span class="wb-chip toegewezen"><i class="bi bi-person"></i>{{ $r['wie'] }}</span>
                            @else
                                <span class="wb-chip">nog niemand</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
@endif
<div class="wb-voet">
    Voorraad volgens de vlootupload van {{ $b['vloot_moment'] ? $b['vloot_moment']->format('d-m H:i') : '—' }} · eerst onderhoud, dan reparatie ·
    bijgewerkt {{ now()->format('H:i') }}
</div>
