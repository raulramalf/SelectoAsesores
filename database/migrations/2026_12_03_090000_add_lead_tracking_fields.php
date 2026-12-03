<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auditoría web (12/11/2026):
 *  - La fecha preferida de la reserva pasa a ser opcional (appointments.date admite null).
 *  - Cada solicitud guarda su origen (página o recurso) y la UTM, y la fecha en que el
 *    visitante aceptó la política de privacidad (consentimiento informado).
 *  - Los leads del test de orden fiscal y de la calculadora llegan por teléfono O email,
 *    así que contact_messages.email admite null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dateTime('date')->nullable()->change();

            $table->string('origin', 40)->nullable();
            $table->string('activity_type', 40)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->timestamp('consent_at')->nullable();
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('email')->nullable()->change();

            $table->string('origin', 40)->default('contacto');
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->timestamp('consent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['origin', 'activity_type', 'utm_source', 'utm_medium', 'utm_campaign', 'consent_at']);
            // No se vuelve a exigir "date": ya puede haber citas sin fecha.
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn(['origin', 'utm_source', 'utm_medium', 'utm_campaign', 'consent_at']);
        });
    }
};
