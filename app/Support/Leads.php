<?php

namespace App\Support;

/**
 * Catálogos y utilidades comunes de los formularios de captación (reserva,
 * landings, contacto, test de orden fiscal y calculadora).
 */
class Leads
{
    /**
     * Motivos de consulta. La clave es lo que se guarda en appointments.reason.
     * Se añaden «empezar como autónomo» y «vendo online», que antes no existían
     * y impedían segmentar (auditoría, apartado Formularios).
     */
    public const MOTIVOS = [
        'empezar_autonomo'  => 'Voy a empezar como autónomo',
        'autonomos'         => 'Ya soy autónomo y quiero ordenar mis impuestos',
        'ecommerce'         => 'Vendo online (tienda propia o marketplace)',
        'declaracion_renta' => 'Declaración de la Renta (IRPF)',
        'asesoria_fiscal'   => 'Asesoría fiscal para mi negocio',
        'contabilidad'      => 'Contabilidad de mi empresa',
        'sociedades'        => 'Tengo o quiero constituir una sociedad',
        'consultoria'       => 'Otra consulta',
    ];

    /** Tipo de actividad (opcional): permite priorizar sin añadir campos obligatorios. */
    public const ACTIVIDADES = [
        'autonomo_nuevo' => 'Voy a darme de alta como autónomo',
        'autonomo'       => 'Autónomo con actividad',
        'tienda_propia'  => 'Tienda online propia',
        'marketplace'    => 'Vendo en marketplaces',
        'sociedad'       => 'Sociedad',
        'particular'     => 'Particular',
        'otro'           => 'Otro',
    ];

    /** Páginas de las que puede venir una solicitud (campo oculto «origen»). */
    public const ORIGENES = [
        'home', 'reserva', 'autonomos', 'ecommerce', 'servicios', 'nosotros',
        'contacto', 'diagnostico', 'calculadora',
    ];

    /**
     * Separa el campo único «teléfono o email» en sus dos posibles valores.
     *
     * @return array{email: ?string, phone: ?string}
     */
    public static function separarContacto(?string $contacto): array
    {
        $contacto = trim((string) $contacto);

        if ($contacto !== '' && filter_var($contacto, FILTER_VALIDATE_EMAIL)) {
            return ['email' => $contacto, 'phone' => null];
        }

        if (self::esTelefono($contacto)) {
            return ['email' => null, 'phone' => $contacto];
        }

        return ['email' => null, 'phone' => null];
    }

    /** Un teléfono válido: solo dígitos, espacios, guiones, paréntesis y «+», con 9 a 15 dígitos. */
    public static function esTelefono(string $valor): bool
    {
        if ($valor === '' || ! preg_match('/^[+()\d\s.\-]+$/', $valor)) {
            return false;
        }

        $digitos = strlen(preg_replace('/\D+/', '', $valor));

        return $digitos >= 9 && $digitos <= 15;
    }

    /** Regla de validación para el campo único «teléfono o email». */
    public static function reglaContacto(): \Closure
    {
        return function (string $atributo, mixed $valor, \Closure $fallar): void {
            $partes = self::separarContacto(is_string($valor) ? $valor : '');

            if ($partes['email'] === null && $partes['phone'] === null) {
                $fallar('Indica un teléfono (9 cifras) o un email válido.');
            }
        };
    }
}
