<?php

use Illuminate\Support\Facades\Route;

// A aplicação é a SPA (web/); aqui só a identificação da API.
Route::get('/', fn () => response()->json(['nome' => config('app.name').' API']));
