<?php

use Illuminate\Support\Facades\Route;

// Route::view() (not a closure) so this route survives `route:cache` in production.
Route::view('/', 'app');
