<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Constancia de afiliacion a riesgos laborales. La expide el centro medico a
 * su nombre, con los datos de afiliacion que verifico; no es el certificado
 * de la ARL, que solo puede emitir la aseguradora.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affiliation_certificates', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('order_number')->unique();
            $table->string('order_code')->unique();

            // Encabezado y pie: ciudad, fecha y hora de expedicion.
            $table->string('city', 80);
            $table->date('issue_date');
            $table->time('issue_time');

            // A quien y por quien esta afiliado el trabajador.
            $table->string('arl_name', 150);
            $table->string('company_name', 150);

            $table->string('work_center', 120);
            $table->unsignedTinyInteger('risk_class');
            $table->decimal('contribution_rate', 5, 3);

            // Fila de la tabla.
            $table->string('document_type', 4)->default('C');
            $table->string('document_number', 20);
            $table->string('full_name', 150);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('contributor_type', 40);
            $table->string('status', 40);

            $table->string('verification_code')->unique();
            $table->timestamp('issued_at');

            $table->timestamp('annulled_at')->nullable();
            $table->string('annulment_reason')->nullable();
            $table->foreignId('annulled_by')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['document_number', 'issue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliation_certificates');
    }
};
