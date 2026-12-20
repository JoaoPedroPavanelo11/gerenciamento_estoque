<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoProdutoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function dados(array $extra = []): array
    {
        return array_merge(['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'preco' => '39,90', 'quantidade' => 10, 'custo_unitario' => '30', 'estoque_minimo' => 5], $extra);
    }

    private function cadastrarComFoto(): Produto
    {
        $this->actingAs($this->usuario)->post('/produtos', $this->dados(['foto' => UploadedFile::fake()->image('cimento.png')]));

        return $this->usuario->produtos()->sole();
    }

    public function test_cadastro_salva_a_foto(): void
    {
        $produto = $this->cadastrarComFoto();

        $this->assertNotNull($produto->foto);
        Storage::disk('public')->assertExists($produto->foto);

        $this->get('/produtos')->assertSee(Storage::url($produto->foto));
    }

    public function test_produto_sem_foto_continua_funcionando(): void
    {
        $this->actingAs($this->usuario)->post('/produtos', $this->dados())->assertRedirect('/produtos');

        $this->assertNull($this->usuario->produtos()->sole()->foto);
    }

    public function test_arquivo_que_nao_e_imagem_e_recusado(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dados(['foto' => UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('foto');

        $this->assertSame(0, Produto::count());
    }

    public function test_foto_maior_que_2mb_e_recusada(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dados(['foto' => UploadedFile::fake()->image('grande.png')->size(3000)]))
            ->assertSessionHasErrors('foto');
    }

    public function test_trocar_a_foto_apaga_a_antiga(): void
    {
        $produto = $this->cadastrarComFoto();
        $fotoAntiga = $produto->foto;

        $this->put("/produtos/{$produto->id}", $this->dados(['foto' => UploadedFile::fake()->image('nova.png')]))
            ->assertRedirect('/produtos');

        $produto->refresh();
        $this->assertNotSame($fotoAntiga, $produto->foto);
        Storage::disk('public')->assertMissing($fotoAntiga);
        Storage::disk('public')->assertExists($produto->foto);
    }

    public function test_remover_a_foto(): void
    {
        $produto = $this->cadastrarComFoto();
        $foto = $produto->foto;

        $this->put("/produtos/{$produto->id}", $this->dados(['remover_foto' => '1']));

        $this->assertNull($produto->refresh()->foto);
        Storage::disk('public')->assertMissing($foto);
    }

    public function test_foto_continua_na_lixeira_e_some_quando_apaga_de_vez(): void
    {
        $produto = $this->cadastrarComFoto();

        $this->delete("/produtos/{$produto->id}");
        Storage::disk('public')->assertExists($produto->foto);

        $this->delete("/produtos/lixeira/{$produto->id}");
        Storage::disk('public')->assertMissing($produto->foto);
    }

    public function test_trocar_a_foto_nao_entra_no_historico(): void
    {
        $produto = $this->cadastrarComFoto();

        $this->assertSame(0, $this->usuario->historicoProdutos()->where('acao', 'editado')->where('produto_id', $produto->id)->count());
    }
}
