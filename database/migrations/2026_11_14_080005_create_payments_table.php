<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->date('month');
            $table->decimal('amount', 10, 2);
            $table->enum('method', ['Efectivo', 'Pago por QR']);
            $table->date('paid_at');
            $table->foreignId('received_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->dateTime('voided_at')->nullable();  // Fecha en que se anulo el pago
            $table->foreignId('voided_by')->nullable()->constrained('users')->cascadeOnUpdate()->restrictOnDelete(); // Usuario que elimino el pago
            $table->string('void_reason')->nullable();  // Razon de la eliminacion
            $table->timestamps();
            // Indices para optimizar consultas frecuentes
            $table->index(['ticket_id', 'month']);
            $table->index('month');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
