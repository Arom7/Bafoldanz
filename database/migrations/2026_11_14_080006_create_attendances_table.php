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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->date('date');
            $table->enum('record_kind', ['session', 'followup'])->default('session');
            $table->date('expired_at')->nullable();

            // Aplicado en caso de que sea una clase de recuperación.
            $table->enum('makeup_status', ['pending', 'completed', 'expired', 'cancelled'])->nullable();

            // Foreign key to the makeup attendance, if any.

            $table->foreignId('makeup_attendance_id')->nullable()->unique()
                ->constrained('attendances')->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            // Foreign key to the attendance type.

            $table->char('attendance_type_code', 1);
            $table->foreign('attendance_type_code')
                ->references('code')
                ->on('attendance_types')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Una marca de clase y un seguimiento por día como máximo.
            $table->unique(['ticket_id', 'date', 'record_kind']);

            $table->index('date');
            $table->index('attendance_type_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
