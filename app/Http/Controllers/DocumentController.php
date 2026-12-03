<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descarga de documentos de clientes. Los archivos viven en el disco privado «documentos»
 * y solo salen por aquí, tras comprobar la DocumentPolicy.
 */
class DocumentController extends Controller
{
    /** Tipos que el navegador puede mostrar sin riesgo; el resto se descarga. */
    private const MOSTRABLES = ['application/pdf', 'image/jpeg', 'image/png'];

    public function show(Document $document): Response
    {
        Gate::authorize('view', $document);

        $disco = Storage::disk('documentos');

        abort_unless($document->url && $disco->exists($document->url), 404);

        $nombre = Str::slug(pathinfo($document->name, PATHINFO_FILENAME)) ?: 'documento';
        $extension = pathinfo($document->url, PATHINFO_EXTENSION);
        $archivo = $extension ? "{$nombre}.{$extension}" : $nombre;

        $tipo = $disco->mimeType($document->url) ?: 'application/octet-stream';
        $mostrar = in_array($tipo, self::MOSTRABLES, true);

        return $disco->response($document->url, $archivo, [
            'Content-Type'           => $tipo,
            'Content-Disposition'    => ($mostrar ? 'inline' : 'attachment') . '; filename="' . $archivo . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ]);
    }
}
