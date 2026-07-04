<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\GachaController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Routes below resolve the cookie-based Player once via the `resolve-player`
// middleware (see App\Http\Middleware\ResolvePlayer) instead of each of
// GameController/PlayerController/CardController/GachaController calling
// PlayerCookieService::resolve() themselves. What happens when there is no
// player (redirect to nickname setup, 401 JSON, or allow null) is still
// decided per-action inside each controller — unchanged from before.
Route::middleware('resolve-player')->group(function () {
    // Public Game Routes
    Route::get('/', [GameController::class, 'welcome'])->name('home');
    Route::get('/game', [GameController::class, 'index'])->name('game.index');
    Route::get('/game/play/{mode}', [GameController::class, 'play'])->name('game.play');
    Route::post('/game/start', [GameController::class, 'start'])->middleware('throttle:game-start')->name('game.start');
    Route::post('/game/start-ranking', [GameController::class, 'startRanking'])->middleware('throttle:game-start')->name('game.start-ranking');
    Route::get('/game/question/{sessionId}', [GameController::class, 'question'])->name('game.question');
    Route::get('/game/next-question/{sessionId}', [GameController::class, 'nextQuestion'])->name('game.next-question');
    Route::get('/game/results/{sessionId}', [GameController::class, 'results'])->name('game.results');
    Route::get('/leaderboard', [GameController::class, 'leaderboard'])->name('game.leaderboard');

    // Player Routes
    Route::get('/nickname-setup', [PlayerController::class, 'showNicknameSetup'])->name('player.nickname-setup');
    Route::post('/nickname-setup', [PlayerController::class, 'setupNickname'])->middleware('throttle:player-nickname')->name('player.setup-nickname');
    Route::get('/edit-nickname', [PlayerController::class, 'editNickname'])->name('player.edit-nickname');
    Route::post('/edit-nickname', [PlayerController::class, 'updateNickname'])->middleware('throttle:player-nickname')->name('player.update-nickname');

    // Gacha Routes
    Route::prefix('gacha')->name('gacha.')->group(function () {
        Route::get('/', [GachaController::class, 'index'])->name('index');
        Route::post('/draw/single', [GachaController::class, 'drawSingle'])->middleware('throttle:gacha-draw')->name('draw.single');
        Route::post('/draw/multiple', [GachaController::class, 'drawMultiple'])->middleware('throttle:gacha-draw')->name('draw.multiple');
    });

    // Card Collection Routes
    Route::prefix('cards')->name('cards.')->group(function () {
        Route::get('/', [CardController::class, 'index'])->name('index');
        Route::get('/collection', [CardController::class, 'collection'])->name('collection');
        Route::get('/stats', [CardController::class, 'stats'])->name('stats');
        Route::get('/{card}', [CardController::class, 'show'])->name('show');
    });

    // Game API Routes
    Route::post('/game/submit-answer', [GameController::class, 'submitAnswer'])->middleware('throttle:game-submit-answer')->name('game.submit-answer');
    Route::post('/game/use-helper', [GameController::class, 'useHelper'])->middleware('throttle:game-use-helper')->name('game.use-helper');
    Route::post('/game/quit', [GameController::class, 'quitGame'])->middleware('throttle:game-quit')->name('game.quit');
});

// Admin Routes
Route::prefix('admin')->middleware(['auth', 'verified', 'role:admin'])->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Subject Management
    Route::resource('subjects', SubjectController::class);

    // Question Management
    Route::resource('questions', QuestionController::class);
    Route::get('subjects/{subject}/questions', [QuestionController::class, 'bySubject'])->name('questions.by-subject');
    Route::post('questions/import', [QuestionController::class, 'import'])->name('questions.import');
    Route::get('questions/export/{subject?}', [QuestionController::class, 'export'])->name('questions.export');
});

// Default Laravel Auth Routes
Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
