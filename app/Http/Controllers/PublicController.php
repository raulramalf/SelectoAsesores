<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

class PublicController extends Controller
{
    public function home()
    {
        return Inertia::render('Public/Home');
    }

    public function servicios()
    {
        return Inertia::render('Public/Services');
    }

    public function nosotros()
    {
        return Inertia::render('Public/About');
    }

    public function contacto()
    {
        return Inertia::render('Public/Contact');
    }

    /** Landing para autónomos nuevos o que quieren orden (/autonomos). */
    public function autonomos()
    {
        return Inertia::render('Public/Landing/Autonomos');
    }

    /** Landing para ecommerce y marketplaces (/ecommerce). */
    public function ecommerce()
    {
        return Inertia::render('Public/Landing/Ecommerce');
    }

    /** Test de orden fiscal: el resultado se calcula en el navegador, sin pedir datos. */
    public function testFiscal()
    {
        abort_unless(config('selecto.funciones.test_fiscal'), 404);

        return Inertia::render('Public/Recursos/TestFiscal');
    }

    /** Calculadora de cuota y neto. Apagada hasta verificar los parámetros con el BOE. */
    public function calculadora()
    {
        abort_unless(config('selecto.funciones.calculadora'), 404);

        return Inertia::render('Public/Recursos/Calculadora', [
            'ejercicio' => config('calculadora.ejercicio'),
            'importeMaximo' => config('calculadora.importe_maximo'),
            // true a partir del 1 de enero siguiente al ejercicio de los parámetros: la página lo avisa.
            'desactualizada' => now()->year > (int) config('calculadora.ejercicio'),
        ]);
    }

    public function legalNotice()
    {
        return Inertia::render('Public/Legal/LegalNotice');
    }

    public function privacyPolicy()
    {
        return Inertia::render('Public/Legal/PrivacyPolicy');
    }

    public function cookiePolicy()
    {
        return Inertia::render('Public/Legal/CPInfo', [
            // Nombre real de la cookie de sesión y su duración, tal y como están configurados.
            'cookieSesion' => config('session.cookie'),
            'minutosSesion' => (int) config('session.lifetime'),
        ]);
    }
}
