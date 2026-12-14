<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = ['nome', 'slug'];

    public const SEM_CATEGORIA = 'sem-categoria';

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class);
    }

    // A lista é fixa, então uma consulta por requisição basta
    public static function todas(): Collection
    {
        return once(fn () => static::orderBy('id')->get());
    }
}
