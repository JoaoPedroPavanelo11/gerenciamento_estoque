<?php

use App\Models\Usuario;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            // Chave que o dono passa para outra pessoa conseguir ver o estoque dele
            $table->string('chave_acesso', 11)->nullable()->unique()->after('telefone');
        });

        // Usuarios que ja existiam ganham uma chave tambem
        DB::table('usuarios')->whereNull('chave_acesso')->orderBy('id')->each(function ($usuario) {
            DB::table('usuarios')
                ->where('id', $usuario->id)
                ->update(['chave_acesso' => Usuario::gerarChaveAcesso()]);
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropUnique(['chave_acesso']);
            $table->dropColumn('chave_acesso');
        });
    }
};
