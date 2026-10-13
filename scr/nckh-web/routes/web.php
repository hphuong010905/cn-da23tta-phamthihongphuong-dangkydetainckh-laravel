<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Read-only UI previews: no authentication, session storage, or form submission.
// Keep these exclusions scoped to the prototype's GET-only routes.
Route::prefix('prototype')->name('prototype.')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->group(function () {
        $samples = require resource_path('prototype/sample-data.php');

        Route::view('/login', 'prototype.login')->name('login');
        Route::view('/dashboard', 'prototype.dashboard', [
            'sampleProjects' => $samples['projects'],
            'sampleEvents' => $samples['events'],
            'sampleTemplates' => $samples['templates'],
        ])->name('dashboard');
        Route::view('/projects', 'prototype.projects', [
            'sampleProjects' => $samples['projects'],
        ])->name('projects');
        Route::view('/projects/create', 'prototype.projects.create')->name('projects.create');
        Route::view('/schedule', 'prototype.schedule', [
            'sampleEvents' => $samples['events'],
        ])->name('schedule');
        Route::view('/documents', 'prototype.documents', [
            'sampleTemplates' => $samples['templates'],
        ])->name('documents');
    });
