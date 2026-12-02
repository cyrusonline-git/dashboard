{{-- Orderrij in Apple-stijl (alleen de Planning-pagina; het startscherm gebruikt planning.rij) --}}
@php
    $st = $o['pick_status'] === 'geleverd' ? 'geleverd'
        : ($o['is_offerte'] ? 'offerte'
        : (!empty($o['niet_op_scanner']) ? 'niet-op-scanner'
        : (!empty($o['referentie_ontbreekt']) ? 'geen-ref'
        : ($o['te_laat'] ? 'te-laat'
        : ($o['pick_status'] === 'volledig' ? 'volledig' : ($o['pick_status'] === 'deels' ? 'deels' : ''))))));
    $soortNaam = ['huur' => 'Huurorder', 'verkoop' => 'Verkooporder', 'transfer_in' => 'Transfer in', 'transfer_uit' => 'Transfer uit', 'retour' => 'Retour', 'offerte' => 'Offerte', 'overig' => 'Order'][$o['soort']] ?? $o['soort'];
    $isTransfer = in_array($o['soort'], ['transfer_in', 'transfer_uit'], true);
    $waar = $isTransfer && !empty($o['hiring_depot'])
        ? ($o['soort'] === 'transfer_in' ? 'van ' : 'naar ').$o['hiring_depot']
        : trim(($o['delivery_name'] ?? '').(!empty($o['city']) ? ' · '.$o['city'] : ''));
    $getal = fn ($x) => rtrim(rtrim(number_format((float) $x, 2, ',', ''), '0'), ',');
    $pct = ($o['total'] ?? 0) > 0 ? max(0, min(100, round(($o['picked'] ?? 0) / $o['total'] * 100))) : 0;
    $verkoper = $o['employee_name'] ?? $o['sales_person'] ?? $o['created_by_code'] ?? '—';
@endphp
<a href="{{ route('planning.show', $o['order_number']) }}" class="pl-rij st-{{ $st }}">
    <span class="streep" aria-hidden="true"></span>
    <div class="pl-min">
        <div class="pl-klant pl-afkap">{{ $o['customer_name'] ?? '—' }}
            @if(!empty($o['note']['vlag']))
                <i class="bi bi-flag-fill pl-vlag" title="{{ $o['note']['opmerking'] ?? 'gemarkeerd' }}"></i>
            @endif
        </div>
        <div class="pl-klein pl-afkap">{{ $waar }}</div>
    </div>
    <div class="kol-soort pl-min">
        <span class="pl-soort {{ $o['soort'] }}">{{ $soortNaam }}</span>
        @if(!empty($o['niet_op_scanner']))
            <div><span class="pl-let rood" title="De kolom PickUpInfo in Smartview (8.7) is leeg: de expeditie ziet deze order niet in InspHire Mobile en pickt hem niet. Vul het profiel in InspHire."><i class="bi bi-exclamation-triangle-fill"></i> Profiel niet ingevuld</span></div>
        @endif
        @if(!empty($o['referentie_ontbreekt']))
            <div><span class="pl-let geel" title="Kolom REF in Smartview (8.7) is leeg of bevat 'volgt': vraag de klant om een referentie of PO-nummer, anders wordt de factuur niet betaald"><i class="bi bi-receipt-cutoff"></i> Referentie / PO ontbreekt</span></div>
        @endif
        @if(!empty($o['bijhuur']))
            <div><span class="pl-let teal" title="Dit contract staat al in huur; dit is een aanvulling">Bijhuur · {{ $o['in_huur_regels'] }} in huur</span></div>
            @if(!empty($o['nieuwe_regels']))
                <div class="pl-bijhuur">
                    @foreach(array_slice($o['nieuwe_regels'], 0, 3) as $l)
                        <strong>{{ $l['qty'] + 0 }}×</strong> {{ $l['item_description'] }}{{ $loop->last ? '' : ' · ' }}
                    @endforeach
                    @if(count($o['nieuwe_regels']) > 3)
                        <span>+{{ count($o['nieuwe_regels']) - 3 }}</span>
                    @endif
                </div>
            @endif
        @endif
    </div>
    <div class="kol-pick">
        @if($o['pick_status'] === 'niet_pickbaar')
            <div class="pl-pick"><span class="rust" title="Alleen brandstof, arbeid of heffingen">niets te picken</span></div>
        @elseif($o['pick_status'] === 'geleverd')
            <div class="pl-pick volledig"><span class="waarde"><i class="bi bi-check-circle-fill"></i> geleverd</span></div>
        @elseif($o['pick_status'] === 'onbekend')
            <div class="pl-pick"><span class="rust">{{ $o['regels'] ? $o['regels'].' regels' : 'nog niet in planning' }}</span></div>
        @elseif($o['pick_status'] === 'geen_regels')
            <div class="pl-pick"><span class="rust">geen regels</span></div>
        @else
            <div class="pl-pick {{ $o['pick_status'] }}">
                <span class="waarde">{{ $getal($o['picked']) }}</span><span class="rust"> / {{ $getal($o['total']) }} gepickt</span>
                <div class="balk"><span style="width:{{ $pct }}%"></span></div>
                @if(!empty($o['bijhuur']) && ($o['nog_te_picken'] ?? 0) > 0)
                    <div class="pl-klein" style="color:var(--pl-rood);font-weight:600">{{ $o['nog_te_picken'] + 0 }} te picken{{ !empty($o['datum_onbekend']) ? ' · datum: zie InspHire' : '' }}</div>
                @endif
            </div>
        @endif
    </div>
    <div class="kol-verkoper pl-klein pl-afkap">{{ $verkoper }}</div>
    <div class="kol-ref pl-klein pl-afkap" title="{{ $o['reference'] }}" style="{{ !empty($o['referentie_ontbreekt']) ? 'color:#8a6100;font-weight:600' : '' }}">{{ !empty($o['referentie_ontbreekt']) ? ($o['reference'] ?: 'geen referentie') : ($o['reference'] ?? '') }}</div>
    <div class="pl-nr d-flex align-items-center gap-2">
        <div>
            <div class="nummer">{{ $o['order_number'] }}</div>
            @if($o['te_laat'])
                <div class="wanneer laat">{{ relatief($o['delivery_date']) }}</div>
            @elseif($o['delivery_date'])
                <div class="wanneer">{{ relatief($o['delivery_date']) }}</div>
            @endif
            @if(!empty($o['hire_start_date']) && $o['hire_start_date'] !== $o['delivery_date'])
                <div class="wanneer" title="Verhuurdatum (start huur) verschilt van de leverdatum">huur vanaf {{ dmy($o['hire_start_date']) }}</div>
            @endif
        </div>
        <i class="bi bi-chevron-right pl-pijl" aria-hidden="true"></i>
    </div>
</a>
