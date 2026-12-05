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

/**
 * Lo mismo para PostgreSQL: database/dinahosting/esquema-postgres.sql se importa desde la herramienta web del
 * hosting. Cómo regenerarlo: scripts/dinahosting/generar-esquema-postgres.sh
 */
it('el esquema de PostgreSQL recoge exactamente las migraciones del proyecto', function () {
    $sql = file_get_contents(base_path('database/dinahosting/esquema-postgres.sql'));

    $enDisco = collect(glob(database_path('migrations/*.php')))
        ->map(fn ($f) => basename($f, '.php'))
        ->sort()->values()->all();

    preg_match_all("/INSERT INTO public\\.migrations VALUES \\(\\d+, '([^']+)', \\d+\\);/", $sql, $m);
    $enSql = collect($m[1])->sort()->values()->all();

    expect($enSql)->toBe($enDisco);
});

it('el esquema de PostgreSQL crea las mismas tablas que el de MySQL', function () {
    $tablas = function (string $archivo, string $patron): array {
        preg_match_all($patron, file_get_contents(base_path("database/dinahosting/{$archivo}")), $m);

        return collect($m[1])->sort()->values()->all();
    };

    $mysql = $tablas('esquema-mysql.sql', '/^CREATE TABLE `([^`]+)`/m');
    $postgres = $tablas('esquema-postgres.sql', '/^CREATE TABLE public\.([a-z_]+) \(/m');

    expect($mysql)->not->toBeEmpty()
        ->and($postgres)->toBe($mysql);
});

it('el esquema de PostgreSQL no trae usuarios, contraseñas ni órdenes que solo entiende psql', function () {
    $sql = file_get_contents(base_path('database/dinahosting/esquema-postgres.sql'));

    // Solo se anotan las migraciones: ningún dato más.
    expect(substr_count($sql, 'INSERT INTO'))->toBe(count(glob(database_path('migrations/*.php'))))
        ->and($sql)->not->toContain('INSERT INTO public.users')
        ->and($sql)->not->toContain('$2y$')
        // Las herramientas web (phpPgAdmin, Adminer…) no entienden las órdenes de psql ni las necesitan.
        ->and($sql)->not->toMatch('/^\\\\/m')
        ->and($sql)->not->toMatch('/^SET /m')
        // Y no debe depender de quién lo importa.
        ->and($sql)->not->toContain('OWNER TO');
});
