<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/home', function () {
    return ('Olá');
});

Route::get('/produto-teste', function () {
    $arrays = [
        ['id' => 1, 'nome' => 'Teclado', 'preco' => 150.90],
        ['id' => 2, 'nome' => 'fone', 'preco' => 20.50]
    ];

    return  $arrays;
});

Route::get('/produto-teste/{id}', function ($id) {

    $arrays = [
        ['id' => 1, 'nome' => 'Teclado', 'preco' => 150.90],
        ['id' => 2, 'nome' => 'fone', 'preco' => 20.50]
    ];

    foreach($arrays as $array){
        if($array['id'] === (int)$id){
            return $array;
        }
    }

    abort(404);
});
