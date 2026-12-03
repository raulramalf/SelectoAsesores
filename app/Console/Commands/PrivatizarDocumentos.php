<?php

namespace App\Console\Commands;

use App\Models\Document;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Mueve los documentos de clientes subidos antes del cambio de seguridad (guardados en el disco
 * «public», accesibles por URL directa) al disco privado «documentos».
 * Es seguro ejecutarlo más de una vez.
 */
class PrivatizarDocumentos extends Command
{
    protected $signature = 'documentos:privatizar';

    protected $description = 'Mueve los documentos de clientes del disco público al privado';

    public function handle(): int
    {
        $publico = Storage::disk('public');
        $privado = Storage::disk('documentos');
        $movidos = $ausentes = 0;

        foreach (Document::whereNotNull('url')->cursor() as $doc) {
            if ($publico->exists($doc->url)) {
                $privado->put($doc->url, $publico->get($doc->url));
                $publico->delete($doc->url);
                $movidos++;
            } elseif (! $privado->exists($doc->url)) {
                $ausentes++;
                $this->warn("Falta el archivo del documento {$doc->id} ({$doc->url})");
            }
        }

        $this->info("Movidos: {$movidos}. Sin archivo en ningún disco: {$ausentes}.");

        return self::SUCCESS;
    }
}
