<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->boolean('custo_pendente')->default(false)->after('custo_medio');
        });

        // Antes do custo ser obrigatório, o estoque inicial entrava com custo 0
        DB::table('produtos')
            ->whereNotNull('usuario_id')
            ->where('quantidade', '>', 0)
            ->where('custo_medio', 0)
            ->update(['custo_pendente' => true]);
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('custo_pendente');
        });
    }
};
