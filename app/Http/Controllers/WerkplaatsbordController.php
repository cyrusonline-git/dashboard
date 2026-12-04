<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WerkplaatsMelding;
use App\Models\WerkplaatsToewijzing;
use App\Services\Rollen;
use App\Services\Werkplaatsbord;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Werkplaatsbord (Wim 04-12-2026): één scherm met wat de werkplaats moet nakijken voor de aankomende orders.
 * - /werkplaats            bord voor iedereen met een dashboardrol; de werkplaatschef wijst per subgroep toe
 * - /werkplaats/mijn       telefoon: mijn subgroepen met Start / +1 nagekeken / Stop
 * - /werkplaats/scherm/... TV: alleen lezen, geheime link zonder login, ververst zichzelf
 */
class WerkplaatsbordController extends Controller
{
    public function index(Werkplaatsbord $bord)
    {
        abort_unless(Rollen::magWerkplaatsbord(), 403);

        return view('werkplaats.index', [
            'b' => $bord->bouw($bord->ruwVoorGebruiker()),
            'monteurs' => Rollen::magToewijzen() ? $bord->monteurs() : [],
            'magToewijzen' => Rollen::magToewijzen(),
            'magNakijken' => Rollen::magNakijken(),
            'schermUrl' => Rollen::magToewijzen() && setting('werkplaatsbord_sleutel') ? route('werkplaats.tv', setting('werkplaatsbord_sleutel')) : null,
        ]);
    }

    public function mijn(Werkplaatsbord $bord)
    {
        abort_unless(Rollen::magNakijken(), 403);
        $b = $bord->bouw($bord->ruwVoorGebruiker());
        $ik = (int) (core_gebruiker()['id'] ?? 0);
        $subs = collect($b['subgroepen']);

        return view('werkplaats.mijn', [
            'b' => $b,
            'mijn' => $subs->filter(fn ($s) => (int) $s['core_user_id'] === $ik && $s['status'] !== 'klaar')->values(),
            'vrij' => $subs->filter(fn ($s) => ! $s['wie'] && $s['status'] === 'open')->values(),
            'klaar' => $subs->filter(fn ($s) => (int) $s['core_user_id'] === $ik && $s['status'] === 'klaar')->values(),
        ]);
    }

    public function scherm(string $sleutel, Werkplaatsbord $bord)
    {
        $this->sleutelOk($sleutel);

        return view('werkplaats.scherm', ['b' => $bord->bouw($bord->ruwVoorScherm()), 'sleutel' => $sleutel]);
    }

    /** Alleen het bord (HTML) voor het verversen zonder knipperen. */
    public function schermData(string $sleutel, Werkplaatsbord $bord)
    {
        $this->sleutelOk($sleutel);

        return response()->view('werkplaats._bord', ['b' => $bord->bouw($bord->ruwVoorScherm()), 'tv' => true, 'magToewijzen' => false, 'monteurs' => []])
            ->header('Cache-Control', 'no-store');
    }

    /** Interactief bord verversen (ingelogd). */
    public function data(Werkplaatsbord $bord)
    {
        abort_unless(Rollen::magWerkplaatsbord(), 403);

        return response()->view('werkplaats._bord', ['b' => $bord->bouw($bord->ruwVoorGebruiker()), 'tv' => false,
            'magToewijzen' => Rollen::magToewijzen(), 'monteurs' => Rollen::magToewijzen() ? $bord->monteurs() : []])->header('Cache-Control', 'no-store');
    }

    public function toewijzen(Request $request, Werkplaatsbord $bord)
    {
        abort_unless(Rollen::magToewijzen(), 403);
        $data = $request->validate(['subgroep' => 'required|string|max:40', 'core_user_id' => 'nullable|integer']);
        $depot = Werkplaatsbord::depot();
        if (empty($data['core_user_id'])) {
            WerkplaatsToewijzing::where('depot', $depot)->where('subgroep', $data['subgroep'])->delete();
            audit('werkplaats.vrijgegeven', $data['subgroep']);

            return $this->terug($request, 'Toewijzing van '.$data['subgroep'].' weggehaald.');
        }
        $monteur = collect($bord->monteurs())->firstWhere('core_user_id', (int) $data['core_user_id']);
        abort_unless($monteur, 422, 'Onbekende monteur.');
        $tw = WerkplaatsToewijzing::firstOrNew(['depot' => $depot, 'subgroep' => $data['subgroep']]);
        $anders = (int) $tw->core_user_id !== (int) $monteur['core_user_id'];
        $tw->fill(['core_user_id' => $monteur['core_user_id'], 'naam' => $monteur['naam'], 'door' => core_gebruiker()['name'] ?? null]
            + ($anders ? ['status' => 'toegewezen', 'gestart_op' => null] : []))->save();
        audit('werkplaats.toegewezen', $data['subgroep'], ['monteur' => $monteur['naam']]);

        return $this->terug($request, $data['subgroep'].' toegewezen aan '.$monteur['naam'].'.');
    }

    public function start(Request $request)
    {
        abort_unless(Rollen::magNakijken(), 403);
        $sub = $request->validate(['subgroep' => 'required|string|max:40'])['subgroep'];
        $ik = core_gebruiker();
        $tw = WerkplaatsToewijzing::firstOrNew(['depot' => Werkplaatsbord::depot(), 'subgroep' => $sub]);
        if ($tw->exists && $tw->core_user_id && (int) $tw->core_user_id !== (int) ($ik['id'] ?? 0) && ! Rollen::magToewijzen()) {
            return $this->terug($request, $sub.' is toegewezen aan '.$tw->naam.'.', 'fout');
        }
        $tw->fill(['core_user_id' => (int) ($ik['id'] ?? 0), 'naam' => $ik['name'] ?? 'Monteur', 'status' => 'bezig', 'gestart_op' => now(),
            'door' => $tw->door ?? ($ik['name'] ?? null)])->save();
        audit('werkplaats.gestart', $sub);

        return $this->terug($request, 'Je bent bezig met '.$sub.'.');
    }

    public function stop(Request $request)
    {
        abort_unless(Rollen::magNakijken(), 403);
        $sub = $request->validate(['subgroep' => 'required|string|max:40'])['subgroep'];
        WerkplaatsToewijzing::where('depot', Werkplaatsbord::depot())->where('subgroep', $sub)->update(['status' => 'toegewezen', 'gestart_op' => null]);
        audit('werkplaats.gestopt', $sub);

        return $this->terug($request, 'Gestopt met '.$sub.'.');
    }

    public function nagekeken(Request $request)
    {
        abort_unless(Rollen::magNakijken(), 403);
        $data = $request->validate(['subgroep' => 'required|string|max:40', 'aantal' => 'required|integer|in:1,-1']);
        $ik = core_gebruiker();
        WerkplaatsMelding::create(['depot' => Werkplaatsbord::depot(), 'subgroep' => $data['subgroep'], 'aantal' => (int) $data['aantal'],
            'core_user_id' => (int) ($ik['id'] ?? 0), 'naam' => $ik['name'] ?? null]);
        audit('werkplaats.nagekeken', $data['subgroep'], ['aantal' => (int) $data['aantal']]);

        return $this->terug($request, $data['aantal'] > 0 ? '+1 nagekeken: '.$data['subgroep'].'.' : 'Correctie: −1 bij '.$data['subgroep'].'.');
    }

    public function sleutel(Request $request)
    {
        abort_unless(Rollen::magToewijzen(), 403);
        // Korte code die je op een TV-afstandsbediening kunt intikken (geen 0/O/1/I/L); alleen-lezen bord (Wim 04-12-2026)
        $tekens = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $tekens[random_int(0, strlen($tekens) - 1)];
        }
        Setting::set('werkplaatsbord_sleutel', $code);
        audit('werkplaats.scherm_sleutel');

        return redirect()->route('werkplaats.bord')->with('ok', 'Nieuwe TV-link gemaakt. De oude link werkt niet meer.');
    }

    private function sleutelOk(string $sleutel): void
    {
        $goed = (string) setting('werkplaatsbord_sleutel', '');
        abort_unless($goed !== '' && strlen($sleutel) >= 8 && hash_equals(strtoupper($goed), strtoupper($sleutel)), 403);
    }

    private function terug(Request $request, string $melding, string $soort = 'ok')
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $soort === 'ok', 'melding' => $melding]);
        }

        return back()->with($soort, $melding);
    }
}
