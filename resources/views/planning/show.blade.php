@extends('layouts.app')
@section('titel', 'Order '.$order['order_number'])
@section('inhoud')
@include('planning._apple')
@php
    $soortNaam = ['huur' => 'Huurorder', 'verkoop' => 'Verkooporder', 'transfer_in' => 'Transfer in', 'transfer_uit' => 'Transfer uit', 'retour' => 'Retour', 'offerte' => 'Offerte', 'overig' => 'Order'][$order['soort']] ?? $order['soort'];
    $terug = url()->previous() !== url()->current() ? url()->previous() : route('planning');
    $verkoper = $order['employee_name'] ?? $order['sales_person'] ?? $order['created_by_code'] ?? '';
    $bijhuur = !empty($order['bijhuur']);
    $pct = ($order['total'] ?? 0) > 0 ? max(0, min(100, round(($order['picked'] ?? 0) / $order['total'] * 100))) : 0;
@endphp
<div class="pl">
    <a href="{{ $terug }}" class="pl-terug"><i class="bi bi-chevron-left"></i> Planning</a>
    <div class="pl-boven">
        <div>
            <div class="mb-1">
                <span class="pl-soort {{ $order['soort'] }}">{{ $soortNaam }}</span>
                @if($bijhuur)
                    <span class="pl-let teal">Bijhuur op lopend contract · {{ $order['in_huur_regels'] }} regels al in huur</span>
                @endif
            </div>
            <h1 class="pl-titel">{{ $order['customer_name'] }}</h1>
            <div class="pl-feiten">
                <span>Order <strong>{{ $order['order_number'] }}</strong></span>
                <span>Levering <strong>{{ dmy($order['delivery_date']) }}</strong> ({{ relatief($order['delivery_date']) }})</span>
                @if(!empty($order['hire_start_date']))
                    <span>Huur vanaf <strong>{{ dmy($order['hire_start_date']) }}</strong>{{ !empty($order['hire_end_date']) ? ' t/m '.dmy($order['hire_end_date']) : '' }}</span>
                @endif
                @if($verkoper !== '')
                    <span>{{ $verkoper }}</span>
                @endif
                @if($order['te_laat'])
                    <span style="color:var(--pl-rood);font-weight:600">Leverdatum voorbij, op te schonen</span>
                @endif
            </div>
        </div>
        @if(!in_array($order['soort'], ['transfer_in', 'transfer_uit', 'retour'], true) && \App\Services\Rollen::magVoorraad())
            <a href="{{ route('voorraad.show', $order['order_number']) }}" class="pl-knop oranje" title="Wat hebben we zelf beschikbaar, waar staat de rest en direct aanvragen bij een collega-depot"><i class="bi bi-search"></i> Voorraad checken</a>
        @endif
    </div>

    @if(!empty($order['referentie_ontbreekt']))
        <div class="pl-banner oranje"><i class="bi bi-receipt-cutoff"></i><div class="tekst"><strong>Klantreferentie of PO-nummer ontbreekt.</strong> De kolom REF is leeg of bevat "volgt" in Smartview (8.7). Vraag de referentie op bij de klant en zet die in InspHire, anders wordt de factuur niet betaald.</div></div>
    @endif
    @if(!empty($order['niet_op_scanner']))
        <div class="pl-banner rood"><i class="bi bi-exclamation-triangle-fill"></i><div class="tekst"><strong>Profiel niet ingevuld.</strong> De kolom PickUpInfo is leeg in Smartview (8.7); de expeditie ziet deze order niet in InspHire Mobile. Vul het profiel in InspHire, dan is het bij de volgende upload in orde.</div></div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <h2 class="pl-kop-sectie">Order</h2>
            <div class="pl-lijst">
                <div class="regel"><span class="lbl">Pickstand</span><span class="val">
                    @if($order['pick_status'] === 'niet_pickbaar')
                        Niets te picken <span class="bijzin">· alleen brandstof, arbeid of heffingen</span>
                    @elseif($order['pick_status'] === 'geleverd')
                        <span style="color:var(--pl-groen);font-weight:600"><i class="bi bi-check-circle-fill"></i> Geleverd</span> <span class="bijzin">· artikelen staan in de WOW</span>
                    @elseif($order['pick_status'] === 'onbekend')
                        Nog niet in 8.7
                    @else
                        <span class="pl-pick {{ $order['pick_status'] }}"><span class="waarde">{{ $order['picked'] }}</span><span class="rust"> / {{ $order['total'] }} gepickt</span><span class="balk d-block"><span style="width:{{ $pct }}%"></span></span></span>
                    @endif
                </span></div>
                <div class="regel"><span class="lbl">Type</span><span class="val">{{ $order['type_raw'] ?? '—' }}</span></div>
                <div class="regel"><span class="lbl">Referentie</span><span class="val">{{ $order['reference'] ?? '—' }}
                    @if(!empty($order['referentie_ontbreekt']))
                        <span class="pl-let geel">ontbreekt</span>
                    @endif
                </span></div>
                <div class="regel"><span class="lbl">Waarde</span><span class="val">{{ $order['goods_value'] !== null ? euro($order['goods_value']) : '—' }}</span></div>
                <div class="regel"><span class="lbl">Leverdatum</span><span class="val">{{ dmy($order['delivery_date']) }} <span class="bijzin">aflevering</span>
                    @if(!empty($order['delivery_date_contract']) && $order['delivery_date_contract'] !== $order['delivery_date'])
                        <div class="bijzin">contract gestart {{ dmy($order['delivery_date_contract']) }}</div>
                    @endif
                </span></div>
                <div class="regel"><span class="lbl">Verhuurdatum</span><span class="val">{{ $order['hire_start_date'] ? dmy($order['hire_start_date']) : '—' }} <span class="bijzin">start huur</span>{!! !empty($order['hire_end_date']) ? '<div class="bijzin">t/m '.e(dmy($order['hire_end_date'])).'</div>' : '' !!}</span></div>
                <div class="regel"><span class="lbl">Aflevering</span><span class="val">{{ $order['delivery_name'] ?? '' }}<div class="bijzin">{{ trim(($order['street'] ?? '').' '.($order['city'] ?? '')) }}</div></span></div>
                <div class="regel"><span class="lbl">Besteld door</span><span class="val">{{ $order['ordered_by'] ?? '—' }}
                    {{-- Contact besteller uit de 8.A (Wim 24-12-2026) --}}
                    @foreach(array_unique(array_filter([$order['besteller_mobiel'] ?? null, $order['besteller_telefoon'] ?? null])) as $tel)
                        <div class="bijzin"><i class="bi bi-telephone"></i> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $tel) }}">{{ $tel }}</a></div>
                    @endforeach
                    @if(!empty($order['besteller_email']))
                        <div class="bijzin"><i class="bi bi-envelope"></i> <a href="mailto:{{ $order['besteller_email'] }}">{{ $order['besteller_email'] }}</a></div>
                    @endif
                </span></div>
                <div class="regel"><span class="lbl">Memo</span><span class="val">{{ $order['memo'] ?? '—' }}</span></div>
                <div class="regel"><span class="lbl">PickUpInfo</span><span class="val">
                    @if(!empty($order['niet_op_scanner']))
                        <span style="color:var(--pl-rood)">leeg, profiel niet ingevuld</span>
                    @else
                        {{ $order['pick_up_info'] ?: '—' }}
                    @endif
                </span></div>
            </div>

            @if(\App\Services\Rollen::magNotitie())
                <h2 class="pl-kop-sectie">Opmerking</h2>
                <form method="post" action="{{ route('planning.notitie', $order['order_number']) }}" class="pl-lijst">
                    @csrf
                    <div class="p-3 pb-2"><textarea name="opmerking" class="pl-veld" rows="3" placeholder="Opmerking bij deze order" aria-label="Opmerking">{{ $order['note']['opmerking'] ?? '' }}</textarea></div>
                    <label class="pl-schakel" style="border-top:1px solid var(--pl-lijn)"><span><i class="bi bi-flag-fill" style="color:var(--pl-rood)"></i> Markeren met vlag</span><input type="checkbox" name="vlag" value="1" @checked(!empty($order['note']['vlag']))></label>
                    <div class="d-flex align-items-center justify-content-between gap-2 px-3 pb-3 pt-1">
                        <span class="pl-klein">{{ !empty($order['note']['updated_at']) ? 'Laatst gewijzigd '.$order['note']['updated_at'] : '' }}</span>
                        <button class="pl-knop oranje">Opslaan</button>
                    </div>
                </form>
            @endif
        </div>
        <div class="col-lg-8">
            <h2 class="pl-kop-sectie">Artikelregels ({{ $regels->count() }}) <span style="text-transform:none;letter-spacing:0">· {{ ($order['regels_bron'] ?? null) === 'planning_regels' ? 'uit 8.7 (regels-export)' : 'uit 3.4' }}, na levering staan de artikelen in "In huur"</span></h2>
            <div class="pl-lijst">
                <div class="table-responsive">
                    <table class="pl-tabel">
                        <thead><tr>
                            <th>Artikel</th><th>Omschrijving</th><th class="r">Aantal</th>
                            @if($bijhuur)
                                <th class="r">Al in huur</th><th class="r">Te leveren</th>
                            @endif
                            <th>Type</th><th>Lever</th><th>Huur t/m</th>
                        </tr></thead>
                        <tbody>
                        @forelse($regels as $r)
                            @php
                                $nieuw = $bijhuur && ($r['te_leveren'] ?? 0) > 0;
                            @endphp
                            <tr class="{{ $nieuw ? 'nieuw' : '' }}">
                                <td><code>{{ $r['item_number'] }}</code>
                                    @if($nieuw)
                                        <span class="pl-let geel">nieuw</span>
                                    @endif
                                </td>
                                <td>{{ $r['item_description'] }}
                                    @if(!empty($r['brandstof']))
                                        <span class="pl-let" style="background:var(--pl-vulling);color:var(--pl-tekst-2)" title="Brandstof wordt bijgeboekt als verkoopartikel; de expeditie hoeft niets te picken">brandstof · niet picken</span>
                                    @elseif(!empty($r['niet_pickbaar']))
                                        <span class="pl-let" style="background:var(--pl-vulling);color:var(--pl-tekst-2)">niet picken</span>
                                    @endif
                                </td>
                                <td class="r">{{ $r['qty'] + 0 }}</td>
                                @if($bijhuur)
                                    <td class="r" style="color:var(--pl-tekst-3)">{{ ($r['al_in_huur'] ?? 0) + 0 }}</td>
                                    <td class="r" style="font-weight:700">{{ ($r['te_leveren'] ?? 0) + 0 }}</td>
                                @endif
                                <td class="pl-klein">{{ $r['type'] }}</td>
                                <td class="pl-klein text-nowrap">{{ dmy($r['delivery_date']) }}</td>
                                <td class="pl-klein text-nowrap">{{ dmy($r['hire_end_date']) }} {{ $r['hire_end_time'] ?? '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="pl-klein p-4">Geen artikelregels in de exports voor deze order. Upload in CORE naast de platte 8.7-View ook de gegroepeerde 8.7-export met artikelregels (kaart "Planning: artikelregels"), dan verschijnen ze hier.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
