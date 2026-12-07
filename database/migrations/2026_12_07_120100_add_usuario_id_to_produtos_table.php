<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            // Dono do produto. Fica nullable para nao quebrar os produtos que ja existem no banco
            $table->foreignId('usuario_id')->nullable()->after('id')
                ->constrained('usuarios')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('usuario_id');
        });
    }
};
