@extends('layouts.app')
@section('titel', 'Mijn werk · werkplaats')
@push('head')
    @include('werkplaats._stijl')
    <style>
        body:has(.wb) { background: #f5f5f7; }
        .wb-mijn { max-width: 760px; margin: 0 auto; }
        .wb-mijn h1 { font-size: 2rem; font-weight: 700; letter-spacing: -.028em; margin: .2rem 0 .2rem; }
        .wb-mijn .intro { color: #6e6e73; margin: 0 0 1.1rem; }
        .wb-mijn h2 { font-size: 1.15rem; font-weight: 700; letter-spacing: -.02em; margin: 1.4rem .2rem .6rem; }
        .wb-taak { background: #fff; border-radius: 18px; padding: 1rem 1.1rem; margin-bottom: .75rem; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .wb-taak.bezig { box-shadow: 0 0 0 2px rgba(255,149,0,.55), 0 1px 2px rgba(0,0,0,.04); }
        .wb-taak-kop { display: flex; justify-content: space-between; gap: .75rem; align-items: flex-start; }
        .wb-taak-kop .naam { font-size: 1.15rem; font-weight: 700; letter-spacing: -.015em; }
        .wb-taak-kop .code { color: #8e8e93; font-size: .82rem; }
        .wb-taak-kop .groot { font-size: 2rem; font-weight: 700; letter-spacing: -.03em; line-height: 1; text-align: right; font-variant-numeric: tabular-nums; }
        .wb-taak-kop .groot small { display: block; font-size: .72rem; color: #8e8e93; font-weight: 600; letter-spacing: 0; margin-top: .2rem; }
        .wb-taak ul { list-style: none; padding: 0; margin: .7rem 0 .2rem; }
        .wb-taak li { display: flex; justify-content: space-between; gap: .75rem; padding: .45rem 0; font-size: .92rem; border-top: .5px solid rgba(60,60,67,.18); }
        .wb-taak li .d { font-weight: 600; font-variant-numeric: tabular-nums; }
        .wb-taak li .k { color: #6e6e73; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
        .wb-taak li .klaar { color: #248a3d; font-weight: 600; }
        .wb-acties { display: grid; grid-template-columns: 1fr 2fr; gap: .5rem; margin-top: .8rem; }
        .wb-acties form { margin: 0; } .wb-acties .wb-knop { width: 100%; padding: .9rem 1rem; font-size: 1rem; }
        .wb-acties .min { grid-column: 1 / -1; text-align: center; }
        .wb-acties .min button { background: none; border: 0; color: #6e6e73; font-size: .85rem; text-decoration: underline; cursor: pointer; }
        .wb-leeg-klein { background: #fff; border-radius: 18px; padding: 1.2rem; color: #6e6e73; text-align: center; }
    </style>
@endpush
@section('inhoud')
<div class="wb wb-mijn">
    <a href="{{ route('werkplaats.bord') }}" class="wb-knop mb-2"><i class="bi bi-chevron-left"></i>Werkplaatsbord</a>
    <h1>Mijn werk</h1>
    <p class="intro">Tik <strong>Start</strong> als je begint en <strong>+1 nagekeken</strong> na elke machine. Het bord en de binnendienst zien het meteen; wat het eerst geleverd moet worden, gaat voor.</p>

    <h2>Aan mij toegewezen</h2>
    @forelse($mijn as $s)
        @include('werkplaats._taak', ['s' => $s, 'mijn' => true])
    @empty
        <div class="wb-leeg-klein">Er is nu niets aan jou toegewezen. Pak hieronder zelf iets op, of vraag de werkplaatschef.</div>
    @endforelse

    @if($vrij->isNotEmpty())
        <h2>Nog niemand op · zelf oppakken</h2>
        @foreach($vrij as $s)
            @include('werkplaats._taak', ['s' => $s, 'mijn' => false])
        @endforeach
    @endif

    @if($klaar->isNotEmpty())
        <h2>Klaar</h2>
        @foreach($klaar as $s)
            <div class="wb-taak" style="opacity:.7"><div class="wb-taak-kop"><div><div class="naam">{{ $s['omschrijving'] ?: $s['subgroep'] }}</div><div class="code">{{ $s['subgroep'] }}</div></div><span class="wb-chip klaar"><i class="bi bi-check-lg"></i>{{ $s['nagekeken'] }} nagekeken</span></div></div>
        @endforeach
    @endif
</div>
@endsection
