<?php

namespace Tests\Feature;

use App\Services\CoreSso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Wim 10-12-2026: voorraadcheck op klantnummer → contracten/offertes van die klant per project, met materieel. */
class VoorraadKlantTest extends TestCase
{
    use RefreshDatabase;

    private function alsBinnendienst(array $contracten): void
    {
        $nep = new class(request(), $contracten) extends CoreSso {
            public array $gevraagd = [];
            public function __construct(Request $r, private array $c) { parent::__construct($r); }
            public function user(bool $force = false): ?array { $u = ['id' => 5, 'name' => 'Bea Binnendienst', 'email' => 'b@boels.nl', 'employee_id' => null, 'is_super_admin' => false, 'allowed_areas' => [], 'allowed_depots' => []]; session(['core_user' => $u, 'core_user_at' => 1]); return $u; }
            public function access(bool $force = false): ?array { return []; }
            public function rollen(?array $access): array { return ['binnendienst']; }
            public function api(string $endpoint, array $query = [], int $ttl = 60): ?array { $this->gevraagd[] = [$endpoint, $query]; return str_contains($endpoint, 'voorraad/contracten') ? ['data' => $this->c] : []; }
            public function employees(): ?array { return []; }
        };
        $this->app->instance(CoreSso::class, $nep);
        $this->withSession(['actieve_rol' => 'binnendienst']);
    }

    public function test_klantnummer_toont_contracten_per_project_met_materieel(): void
    {
        $this->alsBinnendienst([
            ['contract_number' => '7590021516', 'project_number' => '7590003311', 'customer_number' => '662390', 'customer_name' => 'Alco Energy', 'is_offerte' => false,
                'leverdatum' => now()->addDays(2)->toDateString(), 'regels' => 2, 'stuks' => 3, 'verkoper' => 'Pim', 'aflevering' => 'Europoort',
                'materieel' => [['artikel' => '11608', 'subgroep' => '11608', 'omschrijving' => 'Aggregaat diesel 100kVA', 'aantal' => 1, 'datum' => now()->addDays(2)->toDateString()],
                    ['artikel' => '14617', 'subgroep' => '14617', 'omschrijving' => 'Brandstoftank 995L', 'aantal' => 2, 'datum' => null]]],
            ['contract_number' => '7590021413', 'project_number' => null, 'customer_number' => '662390', 'customer_name' => 'Alco Energy', 'is_offerte' => true,
                'leverdatum' => null, 'regels' => 1, 'stuks' => 8, 'verkoper' => null, 'aflevering' => '',
                'materieel' => [['artikel' => '71708', 'subgroep' => '71708', 'omschrijving' => 'Fiets', 'aantal' => 8, 'datum' => null]]],
        ]);
        $this->get('/voorraad?nr=662390')->assertOk()
            ->assertSee('Klant 662390')->assertSee('Alco Energy')
            ->assertSee('Project')->assertSee('7590003311')->assertSee('Zonder project')
            ->assertSee('Aggregaat diesel 100kVA')->assertSee('Brandstoftank 995L')->assertSee('Fiets')
            ->assertSee('offerte');
        $this->assertSame(['klant' => '662390'], app(CoreSso::class)->gevraagd[0][1]);
    }

    public function test_contractnummer_gaat_nog_steeds_naar_de_check(): void
    {
        $this->alsBinnendienst([]);
        $this->get('/voorraad?nr=7590021516')->assertRedirect(route('voorraad.show', '7590021516'));
    }

    public function test_onbekende_klant_geeft_nette_melding(): void
    {
        $this->alsBinnendienst([]);
        $this->get('/voorraad?nr=999999')->assertOk()->assertSee('Geen contracten of offertes');
    }
}
