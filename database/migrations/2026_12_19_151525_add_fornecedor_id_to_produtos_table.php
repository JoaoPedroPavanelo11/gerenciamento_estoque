<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Excluir o fornecedor não apaga os produtos dele: eles só ficam sem fornecedor
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->foreignId('fornecedor_id')->nullable()->after('categoria_id')->constrained('fornecedores')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('produtos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fornecedor_id');
        });
    }
};
