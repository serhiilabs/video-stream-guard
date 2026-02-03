<?php

use App\Models\Video;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $video = Video::first();

    return view('player', ['video' => $video]);
})->name('player');
