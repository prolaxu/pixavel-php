<?php

use Illuminate\Support\Facades\Route;
use Pixavel\Laravel\PageController;

Route::get('manifest', [PageController::class, 'manifest'])->name('pixavel.manifest');
Route::get('pages/{name}', [PageController::class, 'page'])->where('name', '[A-Za-z0-9._-]+')->name('pixavel.page');
Route::post('listen', [PageController::class, 'listen'])->name('pixavel.listen');
