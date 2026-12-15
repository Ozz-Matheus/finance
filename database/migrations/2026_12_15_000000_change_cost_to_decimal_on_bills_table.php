<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El costo pasa de entero a decimal para guardar centavos.
     */
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table): void {
            $table->decimal('cost', 12, 2)->nullable()->change();
        });
    }

    /**
     * Ojo: al revertir se pierden los centavos.
     */
    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table): void {
            $table->integer('cost')->nullable()->change();
        });
    }
};
