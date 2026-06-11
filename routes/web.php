<?php

use App\Http\Controllers\CompetencyController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\RubricController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');

    // Positions + competencies (Phase 3 — Role & Rubric Engine)
    Route::resource('positions', PositionController::class);
    Route::post('positions/{position}/competencies', [CompetencyController::class, 'store'])
        ->name('positions.competencies.store');
    Route::delete('competencies/{competency}', [CompetencyController::class, 'destroy'])
        ->name('competencies.destroy');

    // Rubric drafting + review/publish workflow
    Route::post('positions/{position}/draft-rubric', [RubricController::class, 'draft'])
        ->name('positions.draft-rubric');
    Route::get('rubrics/{rubric}', [RubricController::class, 'show'])->name('rubrics.show');
    Route::post('rubrics/{rubric}/review', [RubricController::class, 'review'])->name('rubrics.review');
    Route::post('rubrics/{rubric}/publish', [RubricController::class, 'publish'])->name('rubrics.publish');
    Route::post('rubrics/{rubric}/fork', [RubricController::class, 'fork'])->name('rubrics.fork');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
