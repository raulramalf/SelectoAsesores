<?php

use Illuminate\Support\Facades\Storage;

/**
 * El disco «public» sirve los avatares (/storage/...). En el hosting sin SSH no existe el enlace
 * simbólico de storage:link, así que FILESYSTEM_PUBLIC_ROOT lo apunta a la carpeta web.
 */
it('el disco public usa storage/app/public salvo que se indique otra carpeta', function () {
    expect(config('filesystems.disks.public.root'))->toBe(storage_path('app/public'));
});

it('FILESYSTEM_PUBLIC_ROOT mueve el disco public a una carpeta relativa a la aplicación', function () {
    // El cierre de config() se evalúa al cargar el fichero; se vuelve a cargar con la variable puesta.
    putenv('FILESYSTEM_PUBLIC_ROOT=../www/storage');
    $_ENV['FILESYSTEM_PUBLIC_ROOT'] = '../www/storage';
    $_SERVER['FILESYSTEM_PUBLIC_ROOT'] = '../www/storage';

    try {
        $configuracion = require config_path('filesystems.php');
        expect($configuracion['disks']['public']['root'])->toBe(base_path('../www/storage'));
    } finally {
        putenv('FILESYSTEM_PUBLIC_ROOT');
        unset($_ENV['FILESYSTEM_PUBLIC_ROOT'], $_SERVER['FILESYSTEM_PUBLIC_ROOT']);
    }
});
