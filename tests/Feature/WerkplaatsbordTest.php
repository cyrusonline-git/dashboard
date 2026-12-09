<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\WerkplaatsMelding;
use App\Models\WerkplaatsToewijzing;
use App\Services\CoreSso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WerkplaatsbordTest extends TestCase
{
    use RefreshDatabase;

    private function kern(): array
    {
        $d = fn ($x) => now()->addDays($x)->toDateString();

        return [
            'depot' => '759', 'horizon' => 15, 'vloot_moment' => now()->subHour()->toDateTimeString(),
            'contracten' => [
                ['contract_number' => '7591', 'klant' => 'Shell', 'aflevering' => 'Pernis', 'leverdatum' => $d(-1), 'regels' => [
                    ['subgroep' => 'KAB', 'omschrijving' => 'Verlengkabel 32A', 'nodig' => 3, 'leverdatum' => $d(-1), 'uit_beschikbaar' => 1, 'uit_onderhoud' => 2, 'uit_reparatie' => 0, 'tekort' => 0],
                    ['subgroep' => 'AGG', 'omschrijving' => 'Aggregaat', 'nodig' => 1, 'leverdatum' => $d(-1), 'uit_beschikbaar' => 1, 'uit_onderhoud' => 0, 'uit_reparatie' => 0, 'tekort' => 0],
                ]],
                ['contract_number' => '7592', 'klant' => 'Dow', 'aflevering' => null, 'leverdatum' => $d(2), 'regels' => [
                    ['subgroep' => 'KAB', 'omschrijving' => 'Verlengkabel 32A', 'nodig' => 3, 'leverdatum' => $d(2), 'uit_beschikbaar' => 0, 'uit_onderhoud' => 2, 'uit_reparatie' => 1, 'tekort' => 0],
                ]],
            ],
            'subgroepen' => [
                ['subgroep' => 'KAB', 'omschrijving' => 'Verlengkabel 32A', 'onderhoud' => 4, 'reparatie' => 1, 'beschikbaar' => 1, 'nodig' => 6, 'uit_onderhoud' => 4, 'uit_reparatie' => 1, 'tekort' => 0, 'eerste_datum' => $d(-1), 'na_te_kijken' => 5],
            ],
        ];
    }

    private function alsRol(array $rollen, int $id = 10, string $naam = 'Piet Monteur'): void
    {
        $kern = $this->kern();
        $nep = new class(request(), $rollen, $id, $naam, $kern) extends CoreSso {
            public function __construct(Request $r, private array $r2, private int $id, private string $naam, private array $kern) { parent::__construct($r); }
            public function user(bool $force = false): ?array { $u = ['id' => $this->id, 'name' => $this->naam, 'email' => 'x@boels.nl', 'employee_id' => null, 'is_super_admin' => false, 'allowed_areas' => [], 'allowed_depots' => []]; session(['core_user' => $u, 'core_user_at' => 1]); return $u; }
            public function access(bool $force = false): ?array { return []; }
            public function rollen(?array $access): array { return $this->r2; }
            public function api(string $endpoint, array $query = [], int $ttl = 60): ?array { return str_contains($endpoint, 'werkplaats') ? $this->kern : null; }
            public function employees(): ?array { return []; }
        };
        $this->app->instance(CoreSso::class, $nep);
        $this->withSession(['actieve_rol' => $rollen[0]]);
    }

    public function test_bord_verdeelt_nagekeken_op_leverdatum_en_toont_kaarten(): void
    {
        $this->alsRol(['werkplaats']);
        WerkplaatsMelding::create(['depot' => '759', 'subgroep' => 'KAB', 'aantal' => 3, 'naam' => 'Piet']);
        WerkplaatsMelding::create(['depot' => '759', 'subgroep' => 'KAB', 'aantal' => 5, 'naam' => 'Piet', 'created_at' => now()->subDays(2)]); // vóór de vlootupload: telt niet

        $b = app(\App\Services\Werkplaatsbord::class)->bouw($this->kern());
        $this->assertSame(2, $b['contracten'][0]['regels'][0]['nagekeken']);   // eerste contract (te laat) eerst vol
        $this->assertSame('klaar', $b['contracten'][0]['regels'][0]['status']);
        $this->assertSame(1, $b['contracten'][1]['regels'][0]['nagekeken']);   // rest naar het volgende
        $this->assertCount(1, $b['contracten'][0]['regels']);                  // AGG komt uit beschikbaar: niet op het bord
        $this->assertSame(2, $b['kpi']['open']);
        $this->assertSame(5, $b['contracten'][0]['regels'][0]['zeven_dagen']);   // 2 (te laat) + 3 (over 2 dagen)
        $this->assertCount(3, $b['controle']);

        $this->get('/werkplaats')->assertOk()->assertSee('Per contract')->assertSee('Verlengkabel 32A')->assertSee('7 dagen')->assertSee('Controle: alle orders');
    }

    public function test_alleen_chef_mag_toewijzen_en_monteur_meldt_af(): void
    {
        User::create(['core_user_id' => 10, 'name' => 'Piet Monteur', 'rollen' => ['werkplaats']]);
        $this->alsRol(['werkplaats']);
        $this->post('/werkplaats/toewijzen', ['subgroep' => 'KAB', 'core_user_id' => 10])->assertForbidden();
        $this->post('/werkplaats/start', ['subgroep' => 'KAB'])->assertRedirect();
        $this->assertSame('bezig', WerkplaatsToewijzing::first()->status);
        $this->post('/werkplaats/nagekeken', ['subgroep' => 'KAB', 'aantal' => 1])->assertRedirect();
        $this->post('/werkplaats/nagekeken', ['subgroep' => 'KAB', 'aantal' => 5])->assertSessionHasErrors('aantal');
        $this->assertSame(1, (int) WerkplaatsMelding::sum('aantal'));
        $this->get('/werkplaats/mijn')->assertOk()->assertSee('Mijn werk')->assertSee('+1 nagekeken');
    }

    public function test_chef_wijst_toe(): void
    {
        User::create(['core_user_id' => 10, 'name' => 'Piet Monteur', 'rollen' => ['werkplaats']]);
        $this->alsRol(['werkplaatschef'], 20, 'Chef');
        $this->post('/werkplaats/toewijzen', ['subgroep' => 'KAB', 'core_user_id' => 10])->assertRedirect();
        $this->assertSame('Piet Monteur', WerkplaatsToewijzing::where('subgroep', 'KAB')->value('naam'));
        $this->get('/werkplaats')->assertOk()->assertSee('Piet Monteur')->assertSee('TV-link maken');
        $this->post('/werkplaats/toewijzen', ['subgroep' => 'KAB', 'core_user_id' => ''])->assertRedirect();
        $this->assertSame(0, WerkplaatsToewijzing::count());
    }

    public function test_alleen_werkplaatsrol_ziet_alleen_werkplaats(): void
    {
        $this->alsRol(['werkplaats']);
        $this->get('/voorraad')->assertRedirect(route('werkplaats.mijn'));
        $this->get('/')->assertRedirect(route('werkplaats.mijn'));
        $this->get('/werkplaats/mijn')->assertOk();
        $this->get('/werkplaats')->assertOk()->assertDontSee('Stockplanner');
    }

    /** Sinds 09-12-2026: de werkplaatschef ziet ook voorraadcheck en stockplanner; alleen de monteur blijft beperkt. */
    public function test_werkplaatschef_ziet_ook_de_voorraadcheck(): void
    {
        $this->alsRol(['werkplaatschef'], 20, 'Chef');
        $this->get('/werkplaats')->assertOk()->assertSee('Voorraadcheck')->assertSee('Stockplanner');
        $this->flushSession();
        $this->alsRol(['werkplaats'], 21, 'Monteur');
        $this->get('/vloot')->assertRedirect(route('werkplaats.mijn'));
    }

    public function test_binnendienst_met_werkplaats_houdt_alles(): void
    {
        $this->alsRol(['binnendienst', 'werkplaats'], 30, 'Combi');
        $this->get('/werkplaats')->assertOk()->assertSee('Stockplanner');
    }

    public function test_mijn_werk_toont_alleen_mijn_subgroepen(): void
    {
        $this->alsRol(['werkplaats']);
        $this->get('/werkplaats/mijn')->assertOk()->assertDontSee('Verlengkabel 32A')->assertSee('niets aan jou toegewezen');
        WerkplaatsToewijzing::create(['depot' => '759', 'subgroep' => 'KAB', 'core_user_id' => 10, 'naam' => 'Piet Monteur']);
        $this->get('/werkplaats/mijn')->assertOk()->assertSee('Verlengkabel 32A');
    }

    public function test_tv_scherm_met_geheime_sleutel(): void
    {
        Http::fake(['*/api/internal/werkplaats*' => Http::response($this->kern())]);
        $sleutel = str_repeat('a', 40);
        Setting::set('werkplaatsbord_sleutel', $sleutel);
        $this->get('/werkplaats/scherm/'.str_repeat('b', 40))->assertForbidden();
        $this->get('/werkplaats/scherm/kort')->assertForbidden();
        $r = $this->get('/werkplaats/scherm/'.$sleutel)->assertOk()->assertSee('Werkplaats')->assertSee('Verlengkabel 32A')->assertDontSee('core_user_id');
        if ($pad = getenv('WB_DUMP')) {
            file_put_contents($pad, $r->getContent());
        }
        $this->get('/werkplaats/scherm/'.$sleutel.'/data')->assertOk()->assertSee('Per contract');
    }
}
