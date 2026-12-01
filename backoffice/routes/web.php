<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

// REDIRECT APP HOME

Route::get('/', function () {
    return redirect('/admin');
});
