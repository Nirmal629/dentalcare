<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ContentPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/about/', [ContentPageController::class, 'about'])->name('about');
Route::get('/services/', [ContentPageController::class, 'services'])->name('services');
Route::get('/service/{slug}/', [ContentPageController::class, 'service'])->name('service.show');
Route::get('/gallery/', [ContentPageController::class, 'gallery'])->name('gallery');
Route::get('/locations/', [ContentPageController::class, 'locations'])->name('locations');
Route::get('/location/{slug}/', [ContentPageController::class, 'location'])->name('location.show');
Route::get('/blog/', [ContentPageController::class, 'blog'])->name('blog');
Route::get('/contact/', [ContentPageController::class, 'contact'])->name('contact');
