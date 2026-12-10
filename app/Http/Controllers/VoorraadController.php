<?php

namespace App\Http\Controllers;

use App\Mail\AanvraagMail;
use App\Models\Aanvraag;
use App\Services\CoreSso;
use App\Services\Rollen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Voorraadcheck: contract- of projectnummer invoeren → wat hebben we zelf, waar staat het anders, aanvragen bij
 * een collega-depot. De berekening gebeurt in CORE (/api/voorraad/contracten/{nr}); aanvragen staan hier.
 */
class VoorraadController extends Controller
{
    public function index(Request $request, CoreSso $core)
    {
        abort_unless(Rollen::magVoorraad(), 403);
        if ($nr = preg_replace('/\D/', '', (string) $request->input('nr'))) {
            // Contract-/offerte-/projectnummers hebben 10 cijfers; korter = klantnummer (Wim 10-12-2026)
            if (strlen($nr) < 9) {
                return $this->klant($nr, $core);
            }

            return redirect()->route('voorraad.show', $nr);
        }
        $mijn = $request->boolean('mijn');
        $depot = setting('voorraad_depot', '759');
        $res = $core->api('/api/voorraad/contracten', ['depot' => $depot, 'employee_id' => $mijn ? Rollen::eigenEmployeeId() : null], 120);
        $lijst = collect($res['data'] ?? []);
        if ($request->input('soort') === 'contract') {
            $lijst = $lijst->where('is_offerte', false);
        } elseif ($request->input('soort') === 'offerte') {
            $lijst = $lijst->where('is_offerte', true);
        }
        $aanvragen = Aanvraag::orderByDesc('id')->limit(8)->get();

        return view('voorraad.index', [
            'lijst' => $lijst->values(),
            'mijn' => $mijn,
            'depot' => $depot,
            'aanvragen' => $aanvragen,
            'openAanvragen' => Aanvraag::whereIn('status', Aanvraag::WACHT)->count(),
            'uploads' => $core->api('/api/sap/uploads', [], 120) ?? [],
        ]);
    }

    /** Klantnummer: alle contracten/offertes van die klant met niet-toegekende regels, per project, met het materieel. */
    private function klant(string $klant, CoreSso $core)
    {
        $res = $core->api('/api/voorraad/contracten', ['klant' => $klant], 60);
        $lijst = collect($res['data'] ?? []);
        $groepen = $lijst->groupBy(fn ($c) => $c['project_number'] ?: '')->sortKeys();

        return view('voorraad.klant', [
            'klant' => $klant,
            'naam' => $lijst->pluck('customer_name')->filter()->first(),
            'groepen' => $groepen,
            'totaal' => ['contracten' => $lijst->count(), 'stuks' => (int) $lijst->sum('stuks'), 'regels' => (int) $lijst->sum('regels')],
            'coreFout' => $res === null,
        ]);
    }

    public function show(string $nr, Request $request, CoreSso $core)
    {
        abort_unless(Rollen::magVoorraad(), 403);
        $opties = $this->opties($request);
        $check = $core->api('/api/voorraad/contracten/'.$nr, $opties, 60);
        if (! $check) {
            return redirect()->route('voorraad')->with('fout', 'CORE niet bereikbaar of nummer onbekend.');
        }
        [$aanvragen, $perSub, $perDepotSub] = $this->aanvragenVoor($nr);
        $rijen = $this->rijenVan($check, $perSub);
        // Per depot: wat er nog aan te vragen valt (advies min wat daar al loopt/toegezegd is)
        $perDepot = collect($check['per_depot'] ?? [])->map(function ($d) use ($perDepotSub, $rijen) {
            $d['regels'] = collect($d['regels'])->map(function ($r) use ($d, $perDepotSub, $rijen) {
                $al = $perDepotSub[$d['depot']][(string) $r['subgroep']] ?? 0;
                $open = (int) ($rijen->firstWhere('subgroep', (string) $r['subgroep'])['nog_te_regelen'] ?? 0);
                $r['al_aangevraagd'] = $al;
                $r['voorstel'] = max(0, min($r['aantal'] - $al, $open));

                return $r;
            })->all();
            $d['voorstel'] = array_sum(array_column($d['regels'], 'voorstel'));
            $d['al_aangevraagd'] = array_sum(array_column($d['regels'], 'al_aangevraagd'));

            return $d;
        });

        return view('voorraad.show', [
            'nr' => $nr,
            'c' => $check,
            'rijen' => $rijen,
            'perContract' => $this->perContract($check, $rijen),
            'perDepot' => $perDepot,
            'aanvragen' => $aanvragen,
            'opties' => $opties,
            'totaal' => [
                'nodig' => $rijen->sum('nodig'),
                'uit_eigen' => $rijen->sum('uit_eigen'),
                'uit_onderhoud' => $rijen->sum(fn ($r) => (int) ($r['uit_eigen_onderhoud'] ?? 0)),
                'toegezegd' => $rijen->sum('toegezegd'),
                'wacht' => $rijen->sum('wacht'),
                'nog' => $rijen->sum('nog_te_regelen'),
                'tekort' => $rijen->sum(fn ($r) => max(0, min($r['tekort'], $r['nog_te_regelen']))),
            ],
        ]);
    }

    public function nieuw(string $nr, string $depot, Request $request, CoreSso $core)
    {
        abort_unless(Rollen::magAanvragen(), 403);
        $check = $core->api('/api/voorraad/contracten/'.$nr, $this->opties($request), 60);
        abort_unless($check && ! empty($check['gevonden']), 404);
        [, , $perDepotSub] = $this->aanvragenVoor($nr);
        $info = collect($check['per_depot'] ?? [])->firstWhere('depot', $depot);
        // Alle subgroepen van de order met wat dit depot vrij heeft (ook als het advies een ander depot koos)
        $regels = collect($check['subgroepen'] ?? [])->map(function ($r) use ($depot, $info, $perDepotSub) {
            $advies = (int) ($r['advies'][$depot] ?? 0);
            $al = (int) ($perDepotSub[$depot][(string) $r['subgroep']] ?? 0);

            return [
                'subgroep' => (string) $r['subgroep'],
                'omschrijving' => $r['omschrijving'],
                'nodig' => $r['nodig'],
                'vrij' => (int) ($r['beschikbaar_per_depot'][$depot] ?? 0),
                'advies' => $advies,
                'al_aangevraagd' => $al,
                'voorstel' => max(0, $advies - $al),
            ];
        })->filter(fn ($r) => $r['vrij'] > 0 || $r['advies'] > 0)->sortByDesc('voorstel')->values();
        $eigen = $check['eigen_depot'];

        return view('voorraad.nieuw', [
            'nr' => $nr,
            'c' => $check,
            'depot' => $depot,
            'depotNaam' => $depots[$depot]['naam'] ?? ($info['naam'] ?? null),
            'depotEmail' => $depots[$depot]['email'] ?? null,
            'eigen' => $eigen,
            'eigenNaam' => $depots[$eigen]['naam'] ?? null,
            'eigenEmail' => $depots[$eigen]['email'] ?? null,
            'regels' => $regels,
            'verhuurdatum' => collect($check['kop'] ?? [])->pluck('verhuurdatum')->filter()->min() ?? collect($check['kop'] ?? [])->pluck('leverdatum')->filter()->min(),
        ]);
    }

    public function verstuur(string $nr, string $depot, Request $request, CoreSso $core)
    {
        abort_unless(Rollen::magAanvragen(), 403);
        $data = $request->validate([
            'regels' => ['required', 'array'],
            'regels.*.aantal' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'regels.*.omschrijving' => ['nullable', 'string', 'max:255'],
            'regels.*.mee' => ['nullable'],
            'aan_email' => ['required', 'email', 'max:255'],
            'verhuurdatum' => ['nullable', 'date'],
            'reactie_voor' => ['nullable', 'date'],
            'opmerking' => ['nullable', 'string', 'max:2000'],
        ]);
        $regels = collect($data['regels'])->map(fn ($r, $sub) => ['subgroep' => (string) $sub, 'omschrijving' => $r['omschrijving'] ?? null, 'aantal' => (int) ($r['aantal'] ?? 0), 'toegezegd' => null])
            ->filter(fn ($r) => $r['aantal'] > 0 && ! empty($data['regels'][$r['subgroep']]['mee']))->values()->all();
        if (! $regels) {
            return back()->withInput()->with('fout', 'Vink minstens één subgroep aan met een aantal.');
        }
        $check = $core->api('/api/voorraad/contracten/'.$nr, $this->opties($request), 60) ?? [];
        $eigen = (string) ($check['eigen_depot'] ?? substr($nr, 0, 3));
        $gebruiker = core_gebruiker() ?? [];
        $cc = collect([$depots[$eigen]['email'] ?? null, $gebruiker['email'] ?? null, setting('voorraad_mail_cc')])
            ->flatMap(fn ($x) => preg_split('/[;,\s]+/', (string) $x))->filter(fn ($x) => filter_var($x, FILTER_VALIDATE_EMAIL))
            ->reject(fn ($x) => strcasecmp($x, $data['aan_email']) === 0)->unique()->values();

        $a = Aanvraag::create([
            'nummer' => $nr,
            'soort' => $check['soort'] ?? 'contract',
            'contracten' => $check['contracten'] ?? [$nr],
            'klant' => collect($check['kop'] ?? [])->pluck('customer_name')->filter()->unique()->implode(', ') ?: null,
            'eigen_depot' => $eigen,
            'eigen_depot_naam' => $depots[$eigen]['naam'] ?? null,
            'depot' => $depot,
            'depot_naam' => $depots[$depot]['naam'] ?? null,
            'aan_email' => $data['aan_email'],
            'cc' => $cc->implode(', ') ?: null,
            'regels' => $regels,
            'aantal' => array_sum(array_column($regels, 'aantal')),
            'verhuurdatum' => $data['verhuurdatum'] ?? null,
            'reactie_voor' => $data['reactie_voor'] ?? null,
            'opmerking' => $data['opmerking'] ?? null,
            'status' => 'verzonden',
            'token' => Str::random(40),
            'core_user_id' => $gebruiker['id'] ?? null,
            'aanvrager_naam' => $gebruiker['name'] ?? null,
            'aanvrager_email' => $gebruiker['email'] ?? null,
        ]);
        try {
            $mail = Mail::to($a->aan_email);
            if ($cc->isNotEmpty()) {
                $mail->cc($cc->all());
            }
            $mail->send(new AanvraagMail($a));
        } catch (\Throwable $e) {
            report($e);
            $a->update(['status' => 'mislukt', 'fout' => mb_substr($e->getMessage(), 0, 1000)]);
        }
        audit('voorraad.aanvraag', $nr, ['depot' => $depot, 'aantal' => $a->aantal, 'status' => $a->status]);

        return redirect()->route('voorraad.show', $nr)->with($a->status === 'mislukt' ? 'fout' : 'ok', $a->status === 'mislukt'
            ? 'Aanvraag opgeslagen, maar de mail kon niet worden verstuurd: '.$a->fout
            : 'Aanvraag verstuurd naar '.($a->depot_naam ?? 'depot '.$depot).' ('.$a->aan_email.'). Je krijgt een mail zodra zij reageren.');
    }

    /**
     * Project: per contract, op volgorde van leverdatum (Wim 02-12-2026). Per subgroep gaat wat er geregeld is eerst
     * naar het contract dat het eerst geleverd moet worden: uit eigen depot → toegezegd → wacht op reactie →
     * aan te vragen → nergens beschikbaar. Zo zie je waar het als eerste knelt. Leeg bij een los contract.
     */
    /** Subgroepen van de check met toegezegd/wacht uit de aanvragen en wat er nog te regelen is. */
    private function rijenVan(array $check, array $perSub): \Illuminate\Support\Collection
    {
        return collect($check['subgroepen'] ?? [])->map(function ($r) use ($perSub) {
            $sub = (string) $r['subgroep'];
            $r['toegezegd'] = $perSub[$sub]['toegezegd'] ?? 0;
            $r['wacht'] = $perSub[$sub]['wacht'] ?? 0;
            $r['geregeld'] = $r['uit_eigen'] + $r['toegezegd'];
            $r['nog_te_regelen'] = max(0, $r['nodig'] - $r['geregeld'] - $r['wacht']);

            return $r;
        });
    }

    /**
     * Werkplaatslijst (Wim 04-12-2026): welke machines in onderhoud/reparatie in het eigen depot moet de werkplaats
     * nakijken, en met welke prio. Prio = volgorde van leverdatum (zoals "Per contract"). Per regel is nodig uit de
     * werkplaats: het deel dat niet uit eigen beschikbare voorraad, toezeggingen of lopende aanvragen komt
     * (uit onderhoud + nog aan te vragen + nergens beschikbaar). Machines: eerst onderhoud, dan reparatie.
     */
    public function werkplaatsExport(string $nr, Request $request, CoreSso $core)
    {
        abort_unless(Rollen::magVoorraad(), 403);
        $opties = $this->opties($request);
        $check = $core->api('/api/voorraad/contracten/'.$nr, $opties, 60);
        abort_unless($check && ! empty($check['gevonden']), 404);
        [, $perSub] = $this->aanvragenVoor($nr);
        $rijen = $this->rijenVan($check, $perSub);
        $eigen = (string) ($check['eigen_depot'] ?? setting('voorraad_depot', '759'));

        $perContract = $this->perContract($check, $rijen);

        // Machines in onderhoud/reparatie in het eigen depot: alleen om het aantal te begrenzen (nummers gaan niet in de lijst)
        $groepen = collect($perContract)->flatMap(fn ($pc) => array_column($pc['regels'], 'subgroep'))->unique()->values()->all();
        $machines = $groepen ? ($core->api('/api/vloot/machines', ['depot' => $eigen, 'groepen' => implode(',', $groepen)], 120)['data'] ?? []) : [];
        $pool = collect($machines)->map(fn ($ms) => array_values($ms))->all();

        // Alleen aantallen per subgroep (Wim 04-12-2026): geen machinenummers en geen "aanvragen bij"-opmerking,
        // de werkplaats moet sleutelen. Aantal = wat nodig is, begrensd door wat er in onderhoud/reparatie staat.
        $kolommen = [
            ['titel' => 'Prio', 'breedte' => 6, 'type' => 'getal'],
            ['titel' => 'Leverdatum', 'breedte' => 12, 'type' => 'datum'],
            ['titel' => 'Contract', 'breedte' => 12],
            ['titel' => 'Klant', 'breedte' => 28],
            ['titel' => 'Subgroep', 'breedte' => 10],
            ['titel' => 'Omschrijving', 'breedte' => 38],
            ['titel' => 'Nodig op contract', 'breedte' => 11, 'type' => 'getal'],
            ['titel' => 'Uit eigen voorraad (beschikbaar)', 'breedte' => 14, 'type' => 'getal'],
            ['titel' => 'Na te kijken (aantal)', 'breedte' => 12, 'type' => 'getal'],
            ['titel' => 'Klaar (paraaf)', 'breedte' => 14],
        ];
        $uit = [];
        $kleuren = [];
        $prio = 0;
        foreach ($perContract as $pc) {
            foreach ($pc['regels'] as $l) {
                $v = $l['verdeling'];
                $nodigWp = ($l['eigen_uit_onderhoud'] ?? 0) + ($v['aanvragen'] ?? 0) + ($v['tekort'] ?? 0);
                $sub = (string) $l['subgroep'];
                $pool[$sub] ??= [];
                $aantal = count(array_splice($pool[$sub], 0, $nodigWp));
                if ($aantal <= 0) {
                    continue;
                }
                $prio++;
                $uit[] = [$prio, $l['leverdatum'] ?: $pc['leverdatum'], $pc['contract_number'], $pc['klant'], $sub, $l['omschrijving'],
                    (int) $l['nodig'], $v['eigen'] ?? 0, $aantal, ''];
                $kleuren[] = ($pc['dagen'] ?? 99) < 0 ? 'rood' : (($pc['dagen'] ?? 99) <= 3 ? 'geel' : '');
            }
        }
        if (! $uit) {
            $uit[] = ['', null, '', '', '', 'Niets na te kijken voor deze order.', '', '', '', ''];
        }

        return \App\Support\Xlsx::download('werkplaatslijst-'.$nr, 'Werkplaats '.$nr, $kolommen, $uit, $kleuren);
    }

    private function perContract(array $check, \Illuminate\Support\Collection $rijen): array
    {
        // Ook bij één contract dezelfde weergave als bij een project (Wim 04-12-2026)
        if (empty($check['gevonden']) || ! array_key_exists('contract_regels', $check)) {
            return [];
        }
        $regels = collect($check['contract_regels'] ?? []);
        $kop = collect($check['kop'] ?? [])->keyBy('contract_number');
        $orders = $check['orders'] ?? [];

        // Potjes per subgroep
        $potjes = [];
        foreach ($rijen as $r) {
            $nog = (int) $r['nog_te_regelen'];
            $tekort = max(0, min((int) $r['tekort'], $nog));
            $potjes[(string) $r['subgroep']] = [
                'eigen' => (int) $r['uit_eigen'],
                'toegezegd' => (int) $r['toegezegd'],
                'wacht' => (int) $r['wacht'],
                'aanvragen' => max(0, $nog - $tekort),
                'tekort' => $tekort,
                'advies' => $nog > 0 ? ($r['advies'] ?? []) : [],
                // Onderhoud in het eigen depot (Wim 04-12-2026): telt mee bij optie "eerst werkplaats" (standaard aan);
                // uit eigen gaat eerst beschikbaar, dan onderhoud
                'eigen_uit_onderhoud' => (int) ($r['uit_eigen_onderhoud'] ?? 0),
                'onderhoud_eigen' => (int) ($r['eigen']['onderhoud'] ?? 0),
            ];
        }

        $perContract = [];
        foreach ($regels as $l) {   // al gesorteerd op leverdatum (CORE)
            $sub = (string) $l['subgroep'];
            $rest = (int) $l['nodig'];
            $verdeling = [];
            foreach (['eigen', 'toegezegd', 'wacht', 'aanvragen', 'tekort'] as $soort) {
                $neem = min($rest, $potjes[$sub][$soort] ?? 0);
                if ($neem > 0) {
                    $verdeling[$soort] = $neem;
                    $potjes[$sub][$soort] -= $neem;
                    $rest -= $neem;
                }
            }
            if ($rest > 0) {   // valt buiten de berekening: als nog te regelen tonen
                $verdeling['aanvragen'] = ($verdeling['aanvragen'] ?? 0) + $rest;
            }
            // Bij welk depot het "aan te vragen"-deel kan: het advies per subgroep, ook op volgorde van leverdatum verdeeld
            $bij = [];
            $teVragen = $verdeling['aanvragen'] ?? 0;
            foreach ($potjes[$sub]['advies'] ?? [] as $depot => $n) {
                if ($teVragen <= 0) {
                    break;
                }
                $neem = min($teVragen, (int) $n);
                if ($neem > 0) {
                    $bij[(string) $depot] = $neem;
                    $potjes[$sub]['advies'][$depot] -= $neem;
                    $teVragen -= $neem;
                }
            }
            // Welk deel van "uit eigen depot" komt uit onderhoud? Beschikbaar gaat op volgorde van leverdatum eerst op.
            $eigenNeem = $verdeling['eigen'] ?? 0;
            $eigenBeschikbaarOver = $potjes[$sub]['eigen'] + $eigenNeem - ($potjes[$sub]['eigen_uit_onderhoud'] ?? 0);
            $uitOnderhoud = max(0, min($eigenNeem, $eigenNeem - max(0, $eigenBeschikbaarOver)));
            // Groen = direct te picken (beschikbaar), grijs = in onderhoud (werkplaats), geel = aanvragen (Wim 04-12-2026)
            if ($uitOnderhoud > 0) {
                $nieuw = [];
                foreach ($verdeling as $soort => $n) {
                    if ($soort === 'eigen') {
                        if ($n - $uitOnderhoud > 0) {
                            $nieuw['eigen'] = $n - $uitOnderhoud;
                        }
                        $nieuw['onderhoud'] = $uitOnderhoud;
                    } else {
                        $nieuw[$soort] = $n;
                    }
                }
                $verdeling = $nieuw;
            }
            $perContract[(string) $l['contract_number']][] = $l + ['verdeling' => $verdeling, 'aanvragen_bij' => $bij,
                'eigen_uit_onderhoud' => $uitOnderhoud, 'onderhoud_eigen' => $potjes[$sub]['onderhoud_eigen'] ?? 0];
        }

        $vandaag = now()->startOfDay();
        $uit = [];
        foreach ($kop as $c => $k) {
            $c = (string) $c;
            $rg = $perContract[$c] ?? [];
            $som = fn (string $soort) => array_sum(array_map(fn ($x) => $x['verdeling'][$soort] ?? 0, $rg));
            $leverdatum = collect($rg)->pluck('leverdatum')->filter()->min() ?? ($k['leverdatum'] ?? null);
            $dagen = $leverdatum ? (int) $vandaag->diffInDays(\Carbon\Carbon::parse($leverdatum)->startOfDay(), false) : null;
            $tekort = $som('tekort');
            $aanvragen = $som('aanvragen');
            $wacht = $som('wacht');
            $o = $orders[$c] ?? null;
            $uit[] = [
                'contract_number' => $c,
                'klant' => $k['customer_name'] ?? null,
                'aflevering' => $k['aflevering'] ?? null,
                'is_offerte' => (bool) ($k['is_offerte'] ?? false),
                'leverdatum' => $leverdatum,
                'dagen' => $dagen,
                'wanneer' => $dagen === null ? 'geen leverdatum'
                    : ($dagen < 0 ? abs($dagen).' dag'.(abs($dagen) === 1 ? '' : 'en').' te laat'
                    : ($dagen === 0 ? 'vandaag' : ($dagen === 1 ? 'morgen' : 'over '.$dagen.' dagen'))),
                'gepickt' => $o ? $o['picked'].'/'.$o['total'].' gepickt' : null,
                'regels' => $rg,
                'nodig' => array_sum(array_column($rg, 'nodig')),
                'tekort' => $tekort,
                'aanvragen' => $aanvragen,
                'wacht' => $wacht,
                'onderhoud' => $som('onderhoud'),
                'status' => ! $rg ? 'toegekend' : ($tekort ? 'tekort' : ($aanvragen ? 'aanvragen' : ($wacht ? 'wacht' : ($som('onderhoud') ? 'werkplaats' : 'geregeld')))),
            ];
        }
        usort($uit, fn ($a, $b) => [$a['leverdatum'] ?? '9999-12-31', $a['contract_number']] <=> [$b['leverdatum'] ?? '9999-12-31', $b['contract_number']]);

        return $uit;
    }

    private function opties(Request $request): array
    {
        return [
            'horizon' => (int) ($request->input('horizon') ?: setting('voorraad_horizon', 21)),
            // Standaard eerst de werkplaats (onderhoud in eigen depot) vóór aanvragen elders: scheelt transport (Wim 04-12-2026)
            'onderhoud' => $request->input('onderhoud', setting('voorraad_onderhoud', '1')) === '1' ? '1' : '0',
            'offertes' => $request->input('offertes', '1') === '0' ? '0' : '1',
        ];
    }

    /** Aanvragen voor dit nummer: lijst, per subgroep [toegezegd, wacht] en per depot per subgroep (lopend + toegezegd). */
    private function aanvragenVoor(string $nr): array
    {
        $aanvragen = Aanvraag::where('nummer', $nr)->orderByDesc('id')->get();
        $perSub = [];
        $perDepotSub = [];
        foreach ($aanvragen as $a) {
            $toeg = $a->toegezegdPerSubgroep();
            foreach ($a->aantalPerSubgroep() as $sub => $n) {
                if (in_array($a->status, Aanvraag::WACHT, true)) {
                    $perSub[$sub]['wacht'] = ($perSub[$sub]['wacht'] ?? 0) + $n;
                    $perDepotSub[$a->depot][$sub] = ($perDepotSub[$a->depot][$sub] ?? 0) + $n;
                } elseif (in_array($a->status, Aanvraag::GEREGELD, true)) {
                    $perSub[$sub]['toegezegd'] = ($perSub[$sub]['toegezegd'] ?? 0) + ($toeg[$sub] ?? 0);
                    $perDepotSub[$a->depot][$sub] = ($perDepotSub[$a->depot][$sub] ?? 0) + ($toeg[$sub] ?? 0);
                }
            }
        }

        return [$aanvragen, $perSub, $perDepotSub];
    }
}
