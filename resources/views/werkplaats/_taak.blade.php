{{-- Eén subgroep op "Mijn werk". Vars: $s (subgroep uit Werkplaatsbord::bouw), $mijn (aan mij toegewezen?) --}}
<div class="wb-taak {{ $s['status'] === 'bezig' ? 'bezig' : '' }}">
    <div class="wb-taak-kop">
        <div style="min-width:0">
            <div class="naam">{{ $s['omschrijving'] ?: $s['subgroep'] }}</div>
            <div class="code">{{ $s['subgroep'] }} · {{ $s['in_onderhoud'] }} in onderhoud{{ $s['in_reparatie'] ? ' · '.$s['in_reparatie'].' in reparatie' : '' }}</div>
            @if($s['status'] === 'bezig')<span class="wb-chip bezig mt-1"><span class="stip"></span>bezig sinds {{ $s['gestart_op']?->format('H:i') }}</span>@endif
        </div>
        <div class="groot">{{ $s['open'] }}<small>nog van {{ $s['na_te_kijken'] }}</small></div>
    </div>
    <div class="wb-voortgang"><span style="width: {{ round(100 * $s['nagekeken'] / max(1, $s['na_te_kijken'])) }}%"></span></div>
    <ul>
        @foreach($s['contracten'] as $c)
            <li>
                <span class="d">{{ $c['leverdatum'] ? \Carbon\Carbon::parse($c['leverdatum'])->locale('nl')->isoFormat('dd D MMM') : '—' }}</span>
                <span class="k">{{ $c['klant'] ?: 'Contract '.$c['contract_number'] }}</span>
                @if($c['open'] === 0)<span class="klaar"><i class="bi bi-check-lg"></i> {{ $c['werkplaats'] }}</span>@else<span>{{ $c['nagekeken'] }}/{{ $c['werkplaats'] }}</span>@endif
            </li>
        @endforeach
    </ul>
    <div class="wb-acties">
        @if($s['status'] === 'bezig' && $mijn)
            <form method="post" action="{{ route('werkplaats.stop') }}">@csrf<input type="hidden" name="subgroep" value="{{ $s['subgroep'] }}"><button class="wb-knop"><i class="bi bi-pause-fill"></i>Stop</button></form>
        @else
            <form method="post" action="{{ route('werkplaats.start') }}">@csrf<input type="hidden" name="subgroep" value="{{ $s['subgroep'] }}"><button class="wb-knop oranje"><i class="bi bi-play-fill"></i>{{ $mijn ? 'Start' : 'Pak op' }}</button></form>
        @endif
        <form method="post" action="{{ route('werkplaats.nagekeken') }}">@csrf<input type="hidden" name="subgroep" value="{{ $s['subgroep'] }}"><input type="hidden" name="aantal" value="1"><button class="wb-knop groen" @disabled($s['open'] <= 0)><i class="bi bi-check-lg"></i>+1 nagekeken</button></form>
        @if($s['nagekeken'] > 0)
            <form method="post" action="{{ route('werkplaats.nagekeken') }}" class="min">@csrf<input type="hidden" name="subgroep" value="{{ $s['subgroep'] }}"><input type="hidden" name="aantal" value="-1"><button>Vergist? −1 terugzetten</button></form>
        @endif
    </div>
</div>
