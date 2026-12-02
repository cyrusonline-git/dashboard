@extends('layouts.app')
@section('titel', $f['verleden'] ? 'Op te schonen' : 'Planning')
@section('inhoud')
@include('planning._apple')
@php
    $basis = array_filter(['q' => $f['q'], 'mijn' => request('mijn')]);
    $vandaag = now()->toDateString();
    $morgen = now()->addDay()->toDateString();
    $dagNaam = function ($dag) use ($vandaag, $morgen) {
        if ($dag === 'geen') {
            return ['Zonder datum', ''];
        }
        $c = \Carbon\Carbon::parse($dag);
        $kort = $c->translatedFormat('l j F');
        if ($dag === $vandaag) {
            return ['Vandaag', $kort];
        }
        if ($dag === $morgen) {
            return ['Morgen', $kort];
        }

        return [ucfirst($c->translatedFormat('l')), $c->translatedFormat('j F Y')];
    };
@endphp
<div class="pl">
    <div class="pl-boven">
        <div>
            <h1 class="pl-titel">{{ $f['verleden'] ? 'Op te schonen' : 'Planning' }}</h1>
            <p class="pl-sub">{{ $f['verleden'] ? 'Orders met een leverdatum vóór vandaag die nog in Smartview open staan. Afsluiten of herplannen.' : 'Te leveren huur- en verkooporders, transfers en offertes. Uitgeleverde orders (artikelen in de WOW) verdwijnen vanzelf.' }}</p>
        </div>
        <nav class="pl-segment" aria-label="Welke orders">
            <a href="{{ route('planning', $basis) }}" class="{{ !$f['verleden'] && !$f['alles'] ? 'actief' : '' }}">Vandaag en later</a>
            <a href="{{ route('planning', ['verleden' => 1] + $basis) }}" class="{{ $f['verleden'] ? 'actief' : '' }}">Op te schonen</a>
            <a href="{{ route('planning', ['alles' => 1] + $basis) }}" class="{{ $f['alles'] ? 'actief' : '' }}">Alles</a>
        </nav>
    </div>

    @include('partials.stand', ['uploads' => $res['uploads'] ?? [], 'soorten' => ['planning', 'reserveringen']])

    @if($nietOpScanner > 0 && !$f['niet_op_scanner'])
        <div class="pl-banner rood">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div class="tekst"><strong>Van {{ $nietOpScanner }} {{ $nietOpScanner === 1 ? 'order is het profiel' : 'orders zijn de profielen' }} niet ingevuld.</strong> De kolom PickUpInfo in Smartview (8.7) is leeg, dus de expeditie ziet {{ $nietOpScanner === 1 ? 'deze order' : 'deze orders' }} niet in InspHire Mobile. Vul {{ $nietOpScanner === 1 ? 'het profiel' : 'de profielen' }} in InspHire.</div>
            <a href="{{ request()->fullUrlWithQuery(['niet_op_scanner' => 1]) }}" class="pl-knop rood">Toon {{ $nietOpScanner === 1 ? 'deze order' : 'deze orders' }}</a>
        </div>
    @endif
    @if($refOntbreekt > 0 && !$f['referentie_ontbreekt'])
        <div class="pl-banner oranje">
            <i class="bi bi-receipt-cutoff"></i>
            <div class="tekst"><strong>Van {{ $refOntbreekt }} {{ $refOntbreekt === 1 ? 'order ontbreekt' : 'orders ontbreekt' }} de klantreferentie of het PO-nummer.</strong> De kolom REF in Smartview (8.7) is leeg of bevat "volgt". Vraag de referentie op bij de klant, anders wordt de factuur niet betaald.</div>
            <a href="{{ request()->fullUrlWithQuery(['referentie_ontbreekt' => 1]) }}" class="pl-knop geel">Toon {{ $refOntbreekt === 1 ? 'deze order' : 'deze orders' }}</a>
        </div>
    @elseif($f['referentie_ontbreekt'])
        <div class="pl-banner oranje">
            <i class="bi bi-receipt-cutoff"></i>
            <div class="tekst">Alleen orders zonder klantreferentie of PO-nummer (kolom REF in Smartview leeg of "volgt").</div>
            <a href="{{ request()->fullUrlWithQuery(['referentie_ontbreekt' => null]) }}" class="pl-knop zacht">Alle orders tonen</a>
        </div>
    @endif
    @if($f['niet_op_scanner'])
        <div class="pl-banner rood">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div class="tekst">Alleen orders waarvan het profiel niet ingevuld is (PickUpInfo leeg): de expeditie ziet ze niet in InspHire Mobile.</div>
            <a href="{{ request()->fullUrlWithQuery(['niet_op_scanner' => null]) }}" class="pl-knop zacht">Alle orders tonen</a>
        </div>
    @endif

    {{-- Werkbalk: filters passen zich direct aan, geen aparte knop nodig --}}
    <form class="pl-werkbalk" method="get" id="plFilter">
        @if($f['verleden'])
            <input type="hidden" name="verleden" value="1">
        @endif
        @if($f['alles'])
            <input type="hidden" name="alles" value="1">
        @endif
        <div class="pl-werkbalk-in">
            <label class="pl-zoek"><i class="bi bi-search"></i><input type="search" name="q" value="{{ $f['q'] }}" placeholder="Zoek klant, order, referentie" aria-label="Zoeken"></label>
            <select name="soort" class="pl-kies" aria-label="Soort">
                <option value="">Alle soorten</option>
                @foreach(['huur' => 'Huurorders', 'verkoop' => 'Verkooporders', 'transfer_in' => 'Transfers in', 'transfer_uit' => 'Transfers uit', 'offerte' => 'Offertes', 'retour' => 'Retouren'] as $k => $l)
                    <option value="{{ $k }}" @selected($f['soort'] === $k)>{{ $l }}</option>
                @endforeach
            </select>
            <select name="employee_id" class="pl-kies" aria-label="Verkoper">
                <option value="">Alle verkopers</option>
                @foreach($verkopers as $id => $naam)
                    <option value="{{ $id }}" @selected((string) $f['employee_id'] === (string) $id)>{{ $naam }}</option>
                @endforeach
            </select>
            <label class="pl-chip"><input type="checkbox" name="mijn" value="1" @checked(request()->boolean('mijn'))> Mijn orders</label>
            <label class="pl-chip"><input type="checkbox" name="bijhuur" value="1" @checked(request()->boolean('bijhuur'))> Bijhuur</label>
            <label class="pl-chip"><input type="checkbox" name="niet_op_scanner" value="1" @checked(request()->boolean('niet_op_scanner'))> Profiel niet ingevuld</label>
            <label class="pl-chip"><input type="checkbox" name="referentie_ontbreekt" value="1" @checked(request()->boolean('referentie_ontbreekt'))> Zonder referentie</label>
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="pl-knop zacht" title="Exporteren naar Excel (CSV)"><i class="bi bi-file-earmark-spreadsheet"></i> Export</a>
            <span class="pl-telling"><strong>{{ $rijen->count() }}</strong> orders · <strong>{{ $rijen->where('pick_status', 'volledig')->count() }}</strong> volledig · <strong>{{ $rijen->where('pick_status', 'deels')->count() }}</strong> deels gepickt</span>
        </div>
    </form>

    @if(isset($geleverd) && $geleverd->isNotEmpty())
        <details class="pl-uitklap">
            <summary>
                <i class="bi bi-check-circle-fill" style="color:#34c759"></i>
                <span><strong>Vandaag al uitgeleverd: {{ $geleverd->count() }} {{ $geleverd->count() === 1 ? 'order' : 'orders' }}</strong> <span class="pl-klein">· {{ euro(collect($geleverd)->sum('goods_value')) }} goederenwaarde</span></span>
                <i class="bi bi-chevron-right pijl"></i>
            </summary>
            <div class="pl-groep">
                @foreach($geleverd as $o)
                    @include('planning.rij-apple', ['o' => $o])
                @endforeach
            </div>
        </details>
    @endif

    @forelse($perDag as $dag => $orders)
        @php
            [$hoofd, $datum] = $dagNaam($dag);
        @endphp
        <section class="pl-dag">
            <div class="pl-dagkop">
                <h2>{{ $hoofd }}<span class="datum">{{ $datum }}</span>
                    @if($dag === $vandaag)
                        <span class="label vandaag">vandaag</span>
                    @elseif($dag !== 'geen' && $dag < $vandaag)
                        <span class="label laat">{{ relatief($dag) }}</span>
                    @endif
                </h2>
                <span class="info">{{ $orders->count() }} {{ $orders->count() === 1 ? 'order' : 'orders' }} · {{ $orders->where('pick_status', 'volledig')->count() }} volledig gepickt</span>
            </div>
            <div class="pl-groep">
                @foreach($orders as $o)
                    @include('planning.rij-apple', ['o' => $o])
                @endforeach
            </div>
        </section>
    @empty
        <div class="pl-leeg"><i class="bi bi-calendar-check" style="font-size:1.8rem;color:#c7c7cc"></i><div class="mt-2">Geen orders gevonden{{ $res === null ? ' (CORE niet bereikbaar of nog geen upload)' : '' }}.</div></div>
    @endforelse

    @if($transfersPerDag->isNotEmpty())
        <h2 class="pl-sectie-titel">Transfers tussen depots</h2>
        <p class="pl-sub mb-3">Materieel dat van of naar een ander depot gaat. Staat los van de klantplanning hierboven. {{ $transfersPerDag->flatten(1)->count() }} transfers.</p>
        @foreach($transfersPerDag as $dag => $orders)
            @php
                [$hoofd, $datum] = $dagNaam($dag);
            @endphp
            <section class="pl-dag">
                <div class="pl-dagkop">
                    <h2>{{ $hoofd }}<span class="datum">{{ $datum }}</span>
                        @if($dag !== 'geen' && $dag < $vandaag)
                            <span class="label laat">{{ relatief($dag) }}</span>
                        @endif
                    </h2>
                    <span class="info">{{ $orders->count() }} {{ $orders->count() === 1 ? 'transfer' : 'transfers' }}</span>
                </div>
                <div class="pl-groep">
                    @foreach($orders as $o)
                        @include('planning.rij-apple', ['o' => $o])
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('plFilter');
    if (!form) return;
    // Keuzes en schakelaars werken direct; zoeken met Enter
    form.querySelectorAll('select, input[type=checkbox]').forEach(function (el) {
        el.addEventListener('change', function () { form.submit(); });
    });
    // Werkbalk krijgt pas een scheidingslijn als hij boven de inhoud zweeft
    function hoogte() { document.documentElement.style.setProperty('--pl-werkh', form.offsetHeight + 'px'); }
    window.addEventListener('resize', hoogte); hoogte();
    function scroll() { form.classList.toggle('los', form.getBoundingClientRect().top <= 57); }
    window.addEventListener('scroll', scroll, { passive: true }); scroll();
})();
</script>
@endpush
