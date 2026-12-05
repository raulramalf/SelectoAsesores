<?php

namespace App\Http\Middleware;

use App\Models\ContactMessage;
use App\Models\News;
use App\Support\Leads;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $noticiasVisibles = $this->hayNoticiasVisibles();

        // SEO: lo pinta el servidor en app.blade.php y lo repite el cliente (SeoHead.vue).
        $seo = Seo::para($request->route()?->getName(), ['noticias_visibles' => $noticiasVisibles]);
        View::share('seo', $seo);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only([
                    'id', 'name', 'email', 'phone', 'role', 'avatar'
                ]),
            ],
            'flash' => [
                'status'  => $request->session()->get('flash.status')  ?? $request->session()->get('status'),
                'success' => $request->session()->get('flash.success') ?? $request->session()->get('success'),
                'error'   => $request->session()->get('flash.error')   ?? $request->session()->get('error'),
            ],
            'mensajes_sin_leer' => $request->user()?->role === 'asesor' || $request->user()?->role === 'admin'
                ? ContactMessage::whereNull('read_at')->count()
                : 0,
            'seo'     => $seo,
            'selecto' => $this->datosPublicos($noticiasVisibles),
        ];
    }

    /**
     * Datos de negocio que la web pública necesita (teléfono, email, precios…).
     * Vienen de config/selecto.php: una sola fuente para toda la web.
     */
    private function datosPublicos(bool $noticiasVisibles): array
    {
        $contacto = config('selecto.contacto');

        return [
            'sitio'    => (string) config('selecto.sitio'),
            'titular'  => config('selecto.titular'),
            'contacto' => [
                'email'            => $contacto['email'],
                'telefono'         => $contacto['telefono'],
                'telefono_visible' => $contacto['telefono_visible'],
                'whatsapp'         => $contacto['whatsapp'],
                'horario'          => $contacto['horario'],
                'instagram'        => $contacto['instagram'] ?: null,
                'linkedin'         => $contacto['linkedin'] ?: null,
            ],
            'fundador'  => [
                ...config('selecto.fundador'),
                'linkedin' => config('selecto.fundador.linkedin') ?: null,
            ],
            'seguro'    => $this->seguro(),
            'pae'       => $this->pae(),
            'precios'   => config('selecto.precios'),
            'oferta'    => $this->ofertaVigente(),
            'funciones' => [
                ...config('selecto.funciones'),
                'noticias' => $noticiasVisibles,
            ],
            'formulario' => [
                'motivos'     => Leads::MOTIVOS,
                'actividades' => Leads::ACTIVIDADES,
            ],
            'cabecera'  => in_array(config('selecto.cabecera'), ['izquierda', 'bloque', 'centrada', 'clasica'], true) ? config('selecto.cabecera') : 'izquierda',
            'contenido_actualizado' => config('selecto.contenido_actualizado'),
            'legal_actualizado'     => config('selecto.legal_actualizado'),
            'analitica' => $this->analitica(),
        ];
    }

    /**
     * La oferta solo se publica si está activa y tiene precio. Con fecha de fin, solo hasta esa fecha;
     * sin fecha de fin se publica «vigente hasta nuevo aviso».
     */
    private function ofertaVigente(): ?array
    {
        $oferta = config('selecto.oferta');

        if (empty($oferta['activa']) || (int) ($oferta['precio'] ?? 0) <= 0) {
            return null;
        }

        $hasta = null;

        if (! empty($oferta['hasta'])) {
            try {
                $fin = \Carbon\Carbon::parse($oferta['hasta'])->endOfDay();
            } catch (\Throwable) {
                return null;
            }

            if ($fin->isPast()) {
                return null;
            }

            $hasta = $fin->toDateString();
        }

        // «meses» solo tiene sentido en cuota mensual; con pago único se ignora aunque el .env lo traiga.
        $mensual = ($oferta['pago'] ?? 'unico') === 'mes';

        return [
            'precio'      => (int) $oferta['precio'],
            'pago'        => $mensual ? 'mes' : 'unico',
            'meses'       => $mensual && $oferta['meses'] ? (int) $oferta['meses'] : null,
            'hasta'       => $hasta,
            'condiciones' => $oferta['condiciones'] ?: null,
        ];
    }

    /**
     * Seguro de responsabilidad civil: la aseguradora y la cobertura solo salen si se han configurado
     * (nunca se inventan); sin ellas se publica únicamente que existe el seguro.
     *
     * @return array{aseguradora: string|null, cobertura: string|null}|null
     */
    private function seguro(): ?array
    {
        $seguro = config('selecto.seguro');

        if (! $seguro['activo']) {
            return null;
        }

        return [
            'aseguradora' => $seguro['aseguradora'] ?: null,
            'cobertura'   => $seguro['cobertura'] ?: null,
        ];
    }

    /**
     * Punto de Atención al Emprendedor: null si está desactivado; si no, `logo` con el fichero oficial
     * (o null mientras no esté, y el pie muestra entonces una etiqueta de texto).
     *
     * @return array{logo: array{src: string, width: int|null, height: int|null}|null}|null
     */
    private function pae(): ?array
    {
        return config('selecto.pae.activo') ? ['logo' => $this->logoPae()] : null;
    }

    /**
     * Logotipo del PAE: la ruta del fichero si existe en public/images/financiacion (pae.svg, .png, .webp o .jpg).
     * Sin fichero no se muestra nada (nunca un logotipo roto ni inventado).
     *
     * @return array{src: string, width: int|null, height: int|null}|null
     */
    private function logoPae(): ?array
    {
        foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
            $ruta = public_path("images/financiacion/pae.{$ext}");
            if (! is_file($ruta)) {
                continue;
            }

            $medidas = $ext === 'svg' ? false : @getimagesize($ruta);

            return [
                'src'    => "/images/financiacion/pae.{$ext}",
                'width'  => $medidas ? $medidas[0] : null,
                'height' => $medidas ? $medidas[1] : null,
            ];
        }

        return null;
    }

    /** Solo se comparte lo necesario para cargar el script de analítica sin cookies. */
    private function analitica(): ?array
    {
        $a = config('selecto.analitica');

        if (empty($a['proveedor']) || empty($a['dominio']) || empty($a['script'])) {
            return null;
        }

        if (! in_array($a['proveedor'], ['plausible', 'umami'], true)) {
            return null;
        }

        return [
            'proveedor' => $a['proveedor'],
            'dominio'   => $a['dominio'],
            'script'    => $a['script'],
        ];
    }

    private function hayNoticiasVisibles(): bool
    {
        try {
            return News::visiblesHoy()->exists();
        } catch (\Throwable) {
            // Sin migrar todavía (p. ej. primera instalación): la web debe cargar igualmente.
            return false;
        }
    }
}
