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
<div class="wb-grid">
    <section>
        <div class="wb-kolomkop"><h2>Per contract</h2><span>op volgorde van leverdatum · wat het eerst weg moet, staat bovenaan</span></div>
        <div class="wb-contracten" id="wbContracten">
            @foreach($b['contracten'] as $c)
                <article class="wb-kaart {{ $c['klaar'] ? 'klaar' : $c['urgentie'] }}">
                    <div class="wb-kaart-kop">
                        <div style="min-width:0">
                            <div class="wb-datum">{{ $c['leverdatum'] ? \Carbon\Carbon::parse($c['leverdatum'])->locale('nl')->isoFormat('dd D MMM') : '—' }}<span class="wb-wanneer">{{ $c['wanneer'] }}</span></div>
                            <div class="wb-klant">{{ $c['klant'] ?: 'Klant onbekend' }}@if($c['aflevering']) · {{ $c['aflevering'] }}@endif</div>
                            <div class="wb-contractnr">Contract {{ $c['contract_number'] }}</div>
                        </div>
                        <div class="wb-teller">
                            <div class="n">{{ $c['nagekeken'] }}<small> / {{ $c['werkplaats'] }}</small></div>
                            <div class="t">{{ $c['klaar'] ? 'klaar' : 'nagekeken' }}</div>
                        </div>
                    </div>
                    @foreach($c['regels'] as $r)
                        <div class="wb-regel">
                            <div class="wb-aantal">{{ $r['werkplaats'] }}<small>×</small></div>
                            <div class="wb-wat">
                                <div class="naam" title="{{ $r['omschrijving'] }}">{{ $r['omschrijving'] ?: $r['subgroep'] }}</div>
                                <div class="code">{{ $r['subgroep'] }}@if($r['reparatie']) · {{ $r['reparatie'] }} uit reparatie @endif</div>
                                @if($r['werkplaats'] <= 16)
                                    <div class="wb-pips" aria-label="{{ $r['nagekeken'] }} van {{ $r['werkplaats'] }} nagekeken">
                                        @for($i = 0; $i < $r['werkplaats']; $i++)
                                            <span class="wb-pip {{ $i < $r['nagekeken'] ? 'k' : '' }} {{ $i >= $r['onderhoud'] ? 'r' : '' }}"></span>
                                        @endfor
                                    </div>
                                @else
                                    <div class="wb-voortgang"><span style="width: {{ round(100 * $r['nagekeken'] / max(1, $r['werkplaats'])) }}%"></span></div>
                                @endif
                            </div>
                            <div>
                                @if($r['status'] === 'klaar')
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
                </article>
            @endforeach
        </div>
    </section>

    <aside>
        <div class="wb-kolomkop"><h2>Komende {{ $b['horizon'] }} dagen</h2><span>totaal per subgroep</span></div>
        <div class="wb-zij">
            @foreach($b['subgroepen'] as $s)
                <div class="wb-tot">
                    <div class="wb-tot-kop">
                        <span class="naam" title="{{ $s['omschrijving'] }}">{{ $s['omschrijving'] ?: $s['subgroep'] }}</span>
                        <span class="n">{{ $s['open'] }}<small> nog · {{ $s['na_te_kijken'] }} totaal</small></span>
                    </div>
                    <div class="wb-voortgang"><span style="width: {{ round(100 * $s['nagekeken'] / max(1, $s['na_te_kijken'])) }}%"></span></div>
                    <div class="wb-tot-sub">
                        <span>{{ $s['subgroep'] }}@if($s['eerste_datum']) · eerst {{ \App\Services\Werkplaatsbord::wanneer((int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($s['eerste_datum'])->startOfDay(), false)) }}@endif @if($s['uit_reparatie'])<span class="wb-chip rep" style="margin-left:.3em">{{ $s['uit_reparatie'] }} rep.</span>@endif</span>
                        @if(!$tv && $magToewijzen && $s['status'] !== 'klaar')
                            <form method="post" action="{{ route('werkplaats.toewijzen') }}" class="m-0">
                                @csrf
                                <input type="hidden" name="subgroep" value="{{ $s['subgroep'] }}">
                                <select name="core_user_id" class="wb-select" onchange="this.form.submit()" aria-label="Monteur voor {{ $s['omschrijving'] }}">
                                    <option value="">— niemand —</option>
                                    @foreach($monteurs as $m)
                                        <option value="{{ $m['core_user_id'] }}" @selected((int) $s['core_user_id'] === $m['core_user_id'])>{{ $m['naam'] }}{{ (int) $s['core_user_id'] === $m['core_user_id'] && $s['status'] === 'bezig' ? ' (bezig)' : '' }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @elseif($s['status'] === 'klaar')
                            <span class="wb-chip klaar"><i class="bi bi-check-lg"></i>klaar</span>
                        @elseif($s['status'] === 'bezig')
                            <span class="wb-chip bezig"><span class="stip"></span>{{ $s['wie'] }}</span>
                        @elseif($s['wie'])
                            <span class="wb-chip toegewezen"><i class="bi bi-person"></i>{{ $s['wie'] }}</span>
                        @else
                            <span class="wb-chip">nog niemand</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </aside>
</div>
@endif
<div class="wb-voet">
    Voorraad volgens de vlootupload van {{ $b['vloot_moment'] ? $b['vloot_moment']->format('d-m H:i') : '—' }} · eerst onderhoud, dan reparatie ·
    bijgewerkt {{ now()->format('H:i') }}
</div>
