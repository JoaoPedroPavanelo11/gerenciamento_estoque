<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nome',
        'email',
        'password',
        'telefone',
    ];

    #[Override]
    protected function casts()
    {
        return [
            'password' => 'hashed'
        ];
    }
}
