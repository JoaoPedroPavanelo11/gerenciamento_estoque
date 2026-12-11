<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            // 4 casas porque a média gera dízimas (ex: 10 / 3 = 3,3333)
            $table->decimal('custo_medio', 12, 4)->default(0)->after('preco');
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropColumn('custo_medio');
        });
    }
};
