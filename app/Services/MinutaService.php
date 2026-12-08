<?php

namespace App\Services;

use App\Models\Contratista;
use Illuminate\Support\Facades\Log;

class MinutaService
{
    public function __construct(
        private PdfApiService $pdfApi,
        private CoreApiClient $core,
    ) {}

    /**
     * Lee la minuta con IA y completa los datos del contrato.
     * Devuelve un aviso para el usuario cuando la minuta es de otra persona.
     */
    public function completarContrato(Contratista $contratista, string $ruta, string $nombre): ?string
    {
        try {
            $analisis = $this->pdfApi->analyzeMinuta($ruta, $nombre);
            if (! $analisis || ! ($analisis['success'] ?? false)) {
                Log::warning("MinutaService: sin resultado para contratista {$contratista->id} — ".($analisis['error'] ?? 'null'));

                return null;
            }

            if ($aviso = $this->avisoSiEsDeOtraPersona($contratista, (string) ($analisis['cedula'] ?? ''))) {
                return $aviso;
            }

            $updates = [];

            // Datos que solo salen de la minuta: se toman del documento más reciente
            foreach (['valor' => 'valor_contrato', 'duracion' => 'duracion_contrato', 'fecha_suscripcion' => 'fecha_suscripcion'] as $origen => $campo) {
                if (! empty($analisis[$origen])) {
                    $updates[$campo] = $analisis[$origen];
                }
            }

            // Datos que también se escriben a mano: la IA solo llena los vacíos
            foreach (['numero_contrato' => 'numero_contrato', 'objeto' => 'objeto_contrato'] as $origen => $campo) {
                if (! empty($analisis[$origen]) && empty($contratista->{$campo})) {
                    $updates[$campo] = $analisis[$origen];
                }
            }

            if ($updates) {
                $contratista->update($updates);
            }
        } catch (\Exception $e) {
            Log::error("MinutaService: error para contratista {$contratista->id}: ".$e->getMessage());
        }

        return null;
    }

    private function avisoSiEsDeOtraPersona(Contratista $contratista, string $cedulaMinuta): ?string
    {
        $enMinuta = preg_replace('/\D/', '', $cedulaMinuta);
        if ($enMinuta === '' || ! $contratista->persona_id) {
            return null;
        }

        $persona = $this->core->obtenerPersona($contratista->persona_id);
        $registrada = preg_replace('/\D/', '', (string) ($persona['numero_identificacion'] ?? ''));
        if ($registrada === '' || $registrada === $enMinuta) {
            return null;
        }

        return "La minuta se guardó, pero la cédula que aparece en ella ({$enMinuta}) no coincide con la del contratista ({$registrada}). "
            .'No se tomó ningún dato del documento: revise que sea el archivo correcto.';
    }
}
