<?php

use App\Http\Controllers\RecordController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', SearchController::class);
// Anything that cannot be a bigint is a 404, instead of a database error.
Route::get('/customers/{customer}', [RecordController::class, 'customer'])->where('customer', '[0-9]{1,18}')->name('customers.show');
Route::get('/opportunities/{opportunity}', [RecordController::class, 'opportunity'])->where('opportunity', '[0-9]{1,18}')->name('opportunities.show');
