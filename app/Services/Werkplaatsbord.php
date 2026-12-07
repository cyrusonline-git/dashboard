<?php

namespace App\Services;

use App\Models\User;
use App\Models\WerkplaatsMelding;
use App\Models\WerkplaatsToewijzing;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Werkplaatsbord (Wim 04-12-2026): wat moet de werkplaats nakijken voor de aankomende orders.
 *
 * - CORE rekent per contract (leverdatum) uit wat uit onderhoud/reparatie moet komen (/api/voorraad/werkplaats).
 * - Hier komen de toewijzingen (welke monteur doet welke subgroep) en de meldingen ("+1 nagekeken") eroverheen.
 * - Nagekeken aantallen gaan per subgroep naar het contract met de vroegste leverdatum.
 * - Een melding telt tot de volgende vlootupload: daarna staat de machine in SAP als beschikbaar en valt hij
 *   vanzelf uit de vraag van CORE (geen dubbeltelling, niets handmatig opruimen).
 */
class Werkplaatsbord
{
    public function __construct(private CoreSso $core) {}

    public static function depot(): string
    {
        return (string) setting('voorraad_depot', '759');
    }

    public static function horizon(): int
    {
        return (int) setting('werkplaats_horizon', 15);
    }

    /** CORE-data namens de ingelogde gebruiker; de laatste goede versie wordt bewaard voor het TV-scherm. */
    public function ruwVoorGebruiker(): ?array
    {
        $data = $this->core->api('/api/voorraad/werkplaats', ['depot' => self::depot(), 'horizon' => self::horizon(), 'offertes' => 0], 60);
        if (is_array($data) && array_key_exists('contracten', $data)) {
            Cache::put($this->cacheSleutel(), $data + ['_opgehaald' => now()->toDateTimeString()], now()->addDays(2));

            return $data;
        }

        return Cache::get($this->cacheSleutel());
    }

    /** CORE-data zonder gebruikerssessie (TV): interne route op dezelfde server, anders de laatst bewaarde versie. */
    public function ruwVoorScherm(): ?array
    {
        $vers = Cache::remember($this->cacheSleutel().':intern', 60, function () {
            try {
                $r = Http::timeout(25)->acceptJson()->withHeaders(\App\Support\CoreIntern::headers())->get(config('core.url').'/api/internal/werkplaats', ['depot' => self::depot(), 'horizon' => self::horizon(), 'offertes' => 0]);

                return $r->ok() && is_array($r->json('contracten')) ? $r->json() : ['__leeg' => true];
            } catch (\Throwable $e) {
                return ['__leeg' => true];
            }
        });
        if (! isset($vers['__leeg'])) {
            Cache::put($this->cacheSleutel(), $vers + ['_opgehaald' => now()->toDateTimeString()], now()->addDays(2));

            return $vers;
        }

        return Cache::get($this->cacheSleutel());
    }

    private function cacheSleutel(): string
    {
        return 'werkplaatsbord:v2:'.self::depot().':'.self::horizon();   // v2: zonder offertes (Wim 04-12-2026)
    }

    /** Het bord: contracten met hun werkplaatsregels, totalen per subgroep en kerncijfers. */
    public function bouw(?array $ruw): array
    {
        $depot = self::depot();
        $ruw ??= [];
        $vlootMoment = ! empty($ruw['vloot_moment']) ? Carbon::parse($ruw['vloot_moment']) : null;

        $meldingQuery = WerkplaatsMelding::where('depot', $depot);
        if ($vlootMoment) {
            $meldingQuery->where('created_at', '>', $vlootMoment);
        }
        $nagekeken = $meldingQuery->selectRaw('subgroep, SUM(aantal) AS n')->groupBy('subgroep')->pluck('n', 'subgroep')->map(fn ($n) => max(0, (int) $n))->all();
        $toewijzingen = WerkplaatsToewijzing::where('depot', $depot)->get()->keyBy('subgroep');
        $pool = $nagekeken;

        $vandaag = now()->startOfDay();
        $tot7 = now()->addDays(7)->toDateString();
        // Totaal na te kijken per subgroep voor orders t/m 7 dagen (achterstallig telt mee) — getal in elke regel
        $zeven = [];
        $controle = [];
        foreach ($ruw['contracten'] ?? [] as $c) {
            foreach ($c['regels'] ?? [] as $r) {
                $wp = (int) ($r['uit_onderhoud'] ?? 0) + (int) ($r['uit_reparatie'] ?? 0);
                $lev = $r['leverdatum'] ?? $c['leverdatum'] ?? null;
                if ($wp > 0 && (! $lev || $lev <= $tot7)) {
                    $zeven[(string) $r['subgroep']] = ($zeven[(string) $r['subgroep']] ?? 0) + $wp;
                }
                $controle[] = ['leverdatum' => $lev, 'contract_number' => $c['contract_number'], 'klant' => $c['klant'] ?? null, 'offerte' => (bool) ($c['offerte'] ?? false),
                    'subgroep' => (string) $r['subgroep'], 'omschrijving' => $r['omschrijving'] ?? '', 'nodig' => (int) $r['nodig'],
                    'beschikbaar' => (int) ($r['uit_beschikbaar'] ?? 0), 'onderhoud' => (int) ($r['uit_onderhoud'] ?? 0),
                    'reparatie' => (int) ($r['uit_reparatie'] ?? 0), 'tekort' => (int) ($r['tekort'] ?? 0)];
            }
        }
        $contracten = [];
        $perSub = [];
        foreach ($ruw['contracten'] ?? [] as $c) {
            $regels = [];
            foreach ($c['regels'] ?? [] as $r) {
                $wp = (int) ($r['uit_onderhoud'] ?? 0) + (int) ($r['uit_reparatie'] ?? 0);
                if ($wp <= 0) {
                    continue;
                }
                $sub = (string) $r['subgroep'];
                $klaar = min($wp, $pool[$sub] ?? 0);
                $pool[$sub] = ($pool[$sub] ?? 0) - $klaar;
                $tw = $toewijzingen[$sub] ?? null;
                $status = $klaar >= $wp ? 'klaar' : ($tw?->status === 'bezig' ? 'bezig' : ($tw ? 'toegewezen' : 'open'));
                $regel = [
                    'subgroep' => $sub, 'omschrijving' => $r['omschrijving'] ?? '', 'nodig' => (int) $r['nodig'],
                    'werkplaats' => $wp, 'onderhoud' => (int) ($r['uit_onderhoud'] ?? 0), 'reparatie' => (int) ($r['uit_reparatie'] ?? 0),
                    'nagekeken' => $klaar, 'open' => $wp - $klaar, 'status' => $status, 'wie' => $tw?->naam,
                    'zeven_dagen' => $zeven[$sub] ?? 0,
                ];
                $regels[] = $regel;
                $perSub[$sub]['contracten'][] = ['contract_number' => $c['contract_number'], 'klant' => $c['klant'] ?? null, 'leverdatum' => $r['leverdatum'] ?? $c['leverdatum'] ?? null] + $regel;
            }
            if (! $regels) {
                continue;
            }
            $lev = $c['leverdatum'] ?? null;
            $dagen = $lev ? (int) $vandaag->diffInDays(Carbon::parse($lev)->startOfDay(), false) : null;
            $open = array_sum(array_column($regels, 'open'));
            $contracten[] = [
                'contract_number' => $c['contract_number'], 'klant' => $c['klant'] ?? null, 'aflevering' => $c['aflevering'] ?? null,
                'offerte' => (bool) ($c['offerte'] ?? false),
                'leverdatum' => $lev, 'dagen' => $dagen, 'wanneer' => self::wanneer($dagen),
                'urgentie' => $dagen === null ? 'later' : ($dagen < 0 ? 'te_laat' : ($dagen <= 1 ? 'nu' : ($dagen <= 3 ? 'binnenkort' : 'later'))),
                'regels' => $regels, 'werkplaats' => array_sum(array_column($regels, 'werkplaats')),
                'nagekeken' => array_sum(array_column($regels, 'nagekeken')), 'open' => $open, 'klaar' => $open === 0,
            ];
        }

        $subTotalen = [];
        foreach ($ruw['subgroepen'] ?? [] as $s) {
            $sub = (string) $s['subgroep'];
            $na = (int) ($s['na_te_kijken'] ?? 0);
            if ($na <= 0) {
                continue;
            }
            $klaar = min($na, $nagekeken[$sub] ?? 0);
            $tw = $toewijzingen[$sub] ?? null;
            $subTotalen[] = [
                'subgroep' => $sub, 'omschrijving' => $s['omschrijving'] ?? '', 'na_te_kijken' => $na, 'nagekeken' => $klaar, 'open' => $na - $klaar,
                'in_onderhoud' => (int) ($s['onderhoud'] ?? 0), 'in_reparatie' => (int) ($s['reparatie'] ?? 0), 'uit_reparatie' => (int) ($s['uit_reparatie'] ?? 0),
                'eerste_datum' => $s['eerste_datum'] ?? null, 'wie' => $tw?->naam, 'core_user_id' => $tw?->core_user_id,
                'status' => $klaar >= $na ? 'klaar' : ($tw?->status === 'bezig' ? 'bezig' : ($tw ? 'toegewezen' : 'open')),
                'gestart_op' => $tw?->gestart_op, 'contracten' => $perSub[$sub]['contracten'] ?? [],
            ];
        }

        $totaal = array_sum(array_column($subTotalen, 'na_te_kijken'));
        $klaarTotaal = array_sum(array_column($subTotalen, 'nagekeken'));
        $bezig = collect($subTotalen)->where('status', 'bezig');

        return [
            'depot' => $depot,
            'horizon' => (int) ($ruw['horizon'] ?? self::horizon()),
            'vloot_moment' => $vlootMoment,
            'opgehaald' => $ruw['_opgehaald'] ?? null,
            'heeft_data' => array_key_exists('contracten', $ruw),
            'contracten' => $contracten,
            'subgroepen' => $subTotalen,
            'controle' => $controle,
            'kpi' => [
                'na_te_kijken' => $totaal,
                'open' => $totaal - $klaarTotaal,
                'nagekeken' => $klaarTotaal,
                'bezig' => $bezig->count(),
                'monteurs_bezig' => $bezig->pluck('wie')->filter()->unique()->count(),
                'vandaag' => (int) WerkplaatsMelding::where('depot', $depot)->where('created_at', '>=', $vandaag)->sum('aantal'),
                'contracten' => count($contracten),
                'te_laat' => collect($contracten)->where('urgentie', 'te_laat')->where('klaar', false)->count(),
            ],
        ];
    }

    /** Monteurs om toe te wijzen: gebruikers die met de rol werkplaats in het dashboard zijn geweest. */
    public function monteurs(): array
    {
        return User::orderBy('name')->get()
            ->filter(fn ($u) => (bool) array_intersect((array) $u->rollen, ['werkplaats', 'werkplaatschef']))
            ->map(fn ($u) => ['core_user_id' => (int) $u->core_user_id, 'naam' => $u->name])->values()->all();
    }

    public static function wanneer(?int $dagen): string
    {
        if ($dagen === null) {
            return 'geen leverdatum';
        }
        if ($dagen < 0) {
            return abs($dagen).' dag'.(abs($dagen) === 1 ? '' : 'en').' te laat';
        }

        return match ($dagen) {
            0 => 'vandaag',
            1 => 'morgen',
            default => 'over '.$dagen.' dagen',
        };
    }
}
