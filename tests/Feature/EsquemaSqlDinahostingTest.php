<?php

/**
 * database/dinahosting/esquema-mysql.sql se importa en phpMyAdmin cuando el hosting no tiene consola.
 * Si alguien añade una migración y no lo regenera, un despliegue por FTP se quedaría sin esa tabla
 * o columna. Este test lo detecta. Cómo regenerarlo: scripts/dinahosting/generar-esquema-sql.sh
 */
it('el esquema SQL de Dinahosting recoge exactamente las migraciones del proyecto', function () {
    $sql = file_get_contents(base_path('database/dinahosting/esquema-mysql.sql'));

    $enDisco = collect(glob(database_path('migrations/*.php')))
        ->map(fn ($f) => basename($f, '.php'))
        ->sort()->values()->all();

    preg_match_all("/\\(\\d+,'([^']+)',\\d+\\)/", $sql, $m);
    $enSql = collect($m[1])->sort()->values()->all();

    expect($enSql)->toBe($enDisco);
});

it('el esquema SQL no trae usuarios, contraseñas ni datos de prueba', function () {
    $sql = file_get_contents(base_path('database/dinahosting/esquema-mysql.sql'));

    expect(substr_count($sql, 'INSERT INTO'))->toBe(1)
        ->and($sql)->toContain('INSERT INTO `migrations`')
        ->and($sql)->not->toContain('INSERT INTO `users`')
        ->and($sql)->not->toContain('$2y$')
        ->and($sql)->toContain('SET FOREIGN_KEY_CHECKS=0;');
});
