<?php

namespace Tests\Feature;

use App\Models\Contratista;
use App\Models\User;
use App\Services\MinutaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MinutaYHistorialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.core_api.url' => 'https://core-fake.test',
            'services.core_api.token' => 'test-token',
        ]);
        Storage::fake('contratos');
        Storage::disk('contratos')->put('minuta.pdf', '%PDF-1.4');
    }

    private function fakeMinuta(string $cedulaEnMinuta): void
    {
        Http::fake([
            '*/analyze-minuta' => Http::response([
                'success' => true, 'cedula' => $cedulaEnMinuta, 'valor' => '$18.000.000',
                'numero_contrato' => 'CPS-999', 'objeto' => 'Objeto leído de la minuta',
            ]),
            'core-fake.test/api/personas/*' => Http::response(['id' => 7, 'numero_identificacion' => '123456']),
        ]);
    }

    public function test_la_minuta_no_reemplaza_numero_ni_objeto_ya_escritos(): void
    {
        $this->fakeMinuta('123.456');
        $contratista = Contratista::create(['persona_id' => 7, 'numero_contrato' => 'CTR-1']);

        $aviso = app(MinutaService::class)->completarContrato($contratista, 'minuta.pdf', 'minuta.pdf');

        $this->assertNull($aviso);
        $contratista->refresh();
        $this->assertSame('CTR-1', $contratista->numero_contrato);
        $this->assertSame('Objeto leído de la minuta', $contratista->objeto_contrato);
        $this->assertSame('$18.000.000', $contratista->valor_contrato);
    }

    public function test_la_minuta_de_otra_persona_no_cambia_nada_y_avisa(): void
    {
        $this->fakeMinuta('999999');
        $contratista = Contratista::create(['persona_id' => 7]);

        $aviso = app(MinutaService::class)->completarContrato($contratista, 'minuta.pdf', 'minuta.pdf');

        $this->assertStringContainsString('no coincide', $aviso);
        $contratista->refresh();
        $this->assertNull($contratista->numero_contrato);
        $this->assertNull($contratista->valor_contrato);
    }

    public function test_el_historial_muestra_el_nombre_de_quien_renovo(): void
    {
        $usuario = User::factory()->create(['rol' => 'admin', 'name' => 'Sonia Pérez']);
        Http::fake([
            'core-fake.test/api/contratistas/*' => Http::response([
                'renovaciones' => [['id' => 1, 'renovado_por' => $usuario->id], ['id' => 2, 'renovado_por' => null]],
            ]),
        ]);
        $contratista = Contratista::create(['persona_id' => 7, 'core_contratista_id' => 4]);

        $this->actingAs($usuario)
            ->getJson("/api/contratistas/{$contratista->id}/historial")
            ->assertOk()
            ->assertJsonPath('0.renovado_por.name', 'Sonia Pérez')
            ->assertJsonPath('1.renovado_por', null);
    }
}
