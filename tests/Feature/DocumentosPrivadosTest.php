<?php

use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('documentos');
    Storage::fake('public');
});

function documentoDe(User $cliente, string $nombre = 'Declaración 2025'): Document
{
    Storage::disk('documentos')->put('documentos/abc123.pdf', '%PDF-1.4 contenido de prueba');

    return Document::create([
        'user_id' => $cliente->id, 'name' => $nombre, 'type' => 'declaracion',
        'url' => 'documentos/abc123.pdf', 'size' => 28, 'uploaded_by' => 'Asesor',
    ]);
}

it('el cliente dueño descarga su documento con cabeceras seguras', function () {
    $cliente = User::factory()->create(['role' => 'cliente']);
    $doc = documentoDe($cliente);

    $respuesta = $this->actingAs($cliente)->get(route('documentos.descargar', $doc));

    $respuesta->assertOk();
    expect($respuesta->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store');
    expect($respuesta->headers->get('Content-Disposition'))->toContain('declaracion-2025.pdf');
});

it('otro cliente no puede descargar un documento ajeno', function () {
    $doc = documentoDe(User::factory()->create(['role' => 'cliente']));
    $intruso = User::factory()->create(['role' => 'cliente']);

    $this->actingAs($intruso)->get(route('documentos.descargar', $doc))->assertForbidden();
});

it('un invitado es enviado a iniciar sesión', function () {
    $doc = documentoDe(User::factory()->create(['role' => 'cliente']));

    $this->get(route('documentos.descargar', $doc))->assertRedirect('/login');
});

it('asesor y admin pueden descargar documentos de cualquier cliente', function (string $rol) {
    $doc = documentoDe(User::factory()->create(['role' => 'cliente']));

    $this->actingAs(User::factory()->create(['role' => $rol]))
        ->get(route('documentos.descargar', $doc))->assertOk();
})->with(['asesor', 'admin']);

it('responde 404 si falta el archivo en el disco', function () {
    $cliente = User::factory()->create(['role' => 'cliente']);
    $doc = documentoDe($cliente);
    Storage::disk('documentos')->delete($doc->url);

    $this->actingAs($cliente)->get(route('documentos.descargar', $doc))->assertNotFound();
});

it('la subida guarda en el disco privado y nunca en el público', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);
    $cliente = User::factory()->create(['role' => 'cliente']);

    $this->actingAs($asesor)->post(route('admin.documentos.store'), [
        'user_id' => $cliente->id, 'name' => 'Factura', 'type' => 'factura',
        'file' => UploadedFile::fake()->createWithContent('factura.pdf', '%PDF-1.4 demo'),
    ])->assertSessionHasNoErrors();

    $doc = Document::first();
    Storage::disk('documentos')->assertExists($doc->url);
    Storage::disk('public')->assertMissing($doc->url);
});

it('rechaza un script disfrazado de PDF y destinatarios que no son clientes', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);
    $cliente = User::factory()->create(['role' => 'cliente']);

    // Archivo real (no el falso de Laravel, que mira el nombre): la comprobación va por contenido
    $ruta = tempnam(sys_get_temp_dir(), 'doc');
    file_put_contents($ruta, '<?php system($_GET["c"]); ?>');
    $disfrazado = new UploadedFile($ruta, 'malo.pdf', 'application/pdf', null, true);

    $this->actingAs($asesor)->post(route('admin.documentos.store'), [
        'user_id' => $cliente->id, 'name' => 'Malo', 'type' => 'otro', 'file' => $disfrazado,
    ])->assertSessionHasErrors('file');

    $this->actingAs($asesor)->post(route('admin.documentos.store'), [
        'user_id' => $asesor->id, 'name' => 'A un asesor', 'type' => 'otro',
        'file' => UploadedFile::fake()->createWithContent('ok.pdf', '%PDF-1.4 demo'),
    ])->assertSessionHasErrors('user_id');

    expect(Document::count())->toBe(0);
});

it('un cliente no puede subir ni borrar documentos', function () {
    $cliente = User::factory()->create(['role' => 'cliente']);
    $doc = documentoDe($cliente);

    $this->actingAs($cliente)->delete(route('admin.documentos.destroy', $doc->id))->assertForbidden();
    $this->actingAs($cliente)->post(route('admin.documentos.store'), [])->assertForbidden();
    expect(Document::count())->toBe(1);
});

it('borrar un documento elimina también el archivo', function () {
    $asesor = User::factory()->create(['role' => 'asesor']);
    $doc = documentoDe(User::factory()->create(['role' => 'cliente']));

    $this->actingAs($asesor)->delete(route('admin.documentos.destroy', $doc->id))->assertRedirect();

    Storage::disk('documentos')->assertMissing('documentos/abc123.pdf');
    expect(Document::count())->toBe(0);
});

it('documentos:privatizar mueve los archivos antiguos del disco público al privado', function () {
    $cliente = User::factory()->create(['role' => 'cliente']);
    Storage::disk('public')->put('documentos/viejo.pdf', 'contenido antiguo');
    Document::create([
        'user_id' => $cliente->id, 'name' => 'Viejo', 'type' => 'otro',
        'url' => 'documentos/viejo.pdf', 'size' => 17, 'uploaded_by' => 'Asesor',
    ]);

    $this->artisan('documentos:privatizar')->assertSuccessful();

    Storage::disk('public')->assertMissing('documentos/viejo.pdf');
    Storage::disk('documentos')->assertExists('documentos/viejo.pdf');
});

it('las páginas de documentos no envían la ruta interna del archivo', function () {
    $cliente = User::factory()->create(['role' => 'cliente']);
    $doc = documentoDe($cliente);

    $this->actingAs($cliente)->get('/dashboard/documentos')->assertOk()
        ->assertDontSee('documentos/abc123.pdf', false);
});
