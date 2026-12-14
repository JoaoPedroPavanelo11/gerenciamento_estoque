<?php

namespace Tests;

use App\Models\Categoria;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function categoriaId(string $slug = 'outros'): int
    {
        return Categoria::where('slug', $slug)->value('id');
    }
}
