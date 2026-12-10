@extends('layouts.app')
@section('titel', 'Voorraadcheck klant '.$klant)
@section('main_klasse', 'breed')
@section('inhoud')
@include('voorraad._nav')
<div class="page-header">
    <div>
        <h1>Klant {{ $klant }} <span class="text-muted fw-normal">{{ $naam ? '· '.$naam : '' }}</span></h1>
        <p>Contracten en offertes van deze klant met regels die nog niet toegekend zijn, per project, met het materieel. Klik op <strong>Check</strong> voor de voorraadcheck van een contract of project.</p>
    </div>
    <a href="{{ route('voorraad') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Ander nummer</a>
</div>

@if($coreFout)
    <div class="alert alert-danger">CORE is niet bereikbaar. Probeer het zo opnieuw.</div>
@elseif($totaal['contracten'] === 0)
    <div class="alert alert-light border">Geen contracten of offertes met niet-toegekende regels voor klantnummer <strong>{{ $klant }}</strong>. Alles is toegekend, het klantnummer klopt niet, of de 3.4 is nog niet geüpload.</div>
@else
    <div class="d-flex gap-3 mb-3 small text-muted">
        <span><strong class="text-body">{{ $totaal['contracten'] }}</strong> contracten/offertes</span>
        <span><strong class="text-body">{{ $totaal['regels'] }}</strong> regels</span>
        <span><strong class="text-body">{{ $totaal['stuks'] }}</strong> stuks nog niet toegekend</span>
    </div>

    @foreach($groepen as $project => $contracten)
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                @if($project !== '')
                    <span><i class="bi bi-folder2-open text-boels me-2"></i>Project <code>{{ $project }}</code> · {{ $contracten->count() }} {{ $contracten->count() === 1 ? 'contract' : 'contracten' }}</span>
                    <a href="{{ route('voorraad.show', $project) }}" class="btn btn-sm btn-boels">Check project</a>
                @else
                    <span><i class="bi bi-file-earmark-text text-boels me-2"></i>Zonder project</span>
                @endif
            </div>
            <div class="card-body p-0">
                @foreach($contracten as $c)
                    @php($telaat = $c['leverdatum'] && $c['leverdatum'] < now()->toDateString())
                    <div class="p-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <a href="{{ route('voorraad.show', $c['contract_number']) }}" class="fw-semibold"><code>{{ $c['contract_number'] }}</code></a>
                                @if($c['is_offerte'])
                                    <span class="soort-badge soort-offerte">offerte</span>
                                @endif
                                <span class="small text-muted ms-2">{{ $c['aflevering'] }}</span>
                                <div class="small {{ $telaat ? 'text-danger fw-semibold' : 'text-muted' }}">levering {{ dmy($c['leverdatum']) }} · {{ $c['regels'] }} regels, {{ $c['stuks'] }} st{{ ($c['verkoper'] ?? null) ? ' · '.$c['verkoper'] : '' }}</div>
                            </div>
                            <a href="{{ route('voorraad.show', $c['contract_number']) }}" class="btn btn-sm btn-outline-boels">Check</a>
                        </div>
                        <table class="table table-sm mb-0 small">
                            <thead><tr><th style="width:5rem" class="text-end">Aantal</th><th style="width:7rem">Subgroep</th><th>Materieel</th><th style="width:7rem">Leverdatum</th></tr></thead>
                            <tbody>
                            @foreach($c['materieel'] ?? [] as $m)
                                <tr>
                                    <td class="text-end fw-semibold">{{ $m['aantal'] }}×</td>
                                    <td><code>{{ $m['subgroep'] }}</code></td>
                                    <td>{{ $m['omschrijving'] }}</td>
                                    <td>{{ dmy($m['datum']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
@endif
@endsection
