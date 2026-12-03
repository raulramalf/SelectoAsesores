<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Carbon\Carbon;

class NewsController extends Controller
{
    public function index()
    {
        return Inertia::render('Public/News', [
            'noticias' => News::visiblesHoy()
                ->orderByDesc('created_at')
                ->get()
        ]);
    }

    public function adminIndex()
    {
        return Inertia::render('Admin/Noticias', [
            'noticias' => News::orderByDesc('created_at')->get()
        ]);
    }

    /**
     * Recepción automatizada desde n8n. Exige la clave N8N_WEBHOOK_TOKEN (ver docs/N8N.md):
     * sin clave configurada o con una clave distinta responde 401 y no guarda nada.
     * La noticia entra como «pendiente» y solo se publica al aprobarla en el panel.
     */
    public function storeFromN8n(Request $request)
    {
        $esperado = (string) config('services.n8n.token');
        $recibido = (string) ($request->bearerToken() ?: $request->header('X-Webhook-Token', ''));

        if ($esperado === '' || $recibido === '' || ! hash_equals($esperado, $recibido)) {
            Log::warning('Webhook de noticias rechazado: clave ausente o incorrecta', ['ip' => $request->ip()]);

            return response()->json(['status' => 'unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'titulo'    => ['required', 'string', 'max:255'],
            'resumen'   => ['nullable', 'string', 'max:3000'],
            'fuente'    => ['nullable', 'string', 'max:255'],
            // Solo http/https: un «javascript:» en un enlace sería un XSS almacenado
            'url'       => ['nullable', 'url:http,https', 'max:2048'],
            'categoria' => ['nullable', 'string', 'max:100'],
            'imagen'    => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'invalid', 'errors' => $validator->errors()], 422);
        }

        $d = $validator->validated();
        $slug = Str::slug(Str::limit($d['titulo'], 200, ''));

        // Idempotente: reenviar el mismo título no modifica ni despublica una noticia existente.
        if ($slug === '' || News::where('slug', $slug)->exists()) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        News::create([
            'slug'       => $slug,
            'title'      => $d['titulo'],
            'summary'    => $d['resumen'] ?? null,
            'content'    => $d['resumen'] ?? null,
            'source'     => $d['fuente'] ?? null,
            'source_url' => $d['url'] ?? null,
            'category'   => $d['categoria'] ?? 'FISCAL',
            'image'      => $d['imagen'] ?? null,
            'status'     => 'pending',
        ]);

        return response()->json(['status' => 'created'], 201);
    }

    public function aprobar(News $noticia)
    {
        $noticia->update(['status' => 'published']);
        return back();
    }

    public function destroy(News $noticia)
    {
        $noticia->delete();
        return back();
    }

    public function destroyAll()
    {
        News::truncate();
        return back();
    }
}