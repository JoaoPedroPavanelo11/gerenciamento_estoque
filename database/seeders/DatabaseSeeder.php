<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public const EMAIL_DEMO = 'demo@estoque.test';

    public const SENHA_DEMO = 'senha12345';

    public function run(): void
    {
        if (Usuario::where('email', self::EMAIL_DEMO)->exists()) {
            $this->command?->warn('A conta de demonstração já existe, nada foi criado.');

            return;
        }

        $demo = Usuario::create([
            'nome' => 'Loja Demonstração',
            'email' => self::EMAIL_DEMO,
            'telefone' => '(14) 99999-0000',
            'password' => self::SENHA_DEMO,
        ]);

        $this->callWith(ProdutoSeeder::class, ['dono' => $demo]);

        $this->command?->info('Entre com ' . self::EMAIL_DEMO . ' / ' . self::SENHA_DEMO);
    }
}
