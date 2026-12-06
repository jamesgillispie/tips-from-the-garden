<?php

/*
|--------------------------------------------------------------------------
| Design prototypes (local only)
|--------------------------------------------------------------------------
| Throwaway visual explorations. Loaded from routes/web.php only when
| APP_ENV=local, so none of this is reachable in production. Nothing here
| touches the live templates, models, or database — each prototype renders
| the same static fixture (resources/prototypes/journal-entry.php).
|
| Assets (photos + the source memo) live in storage/app/private/prototypes/,
| which is gitignored; they're streamed through the asset route below.
*/

use Illuminate\Support\Facades\Route;

Route::prefix('prototypes/journal-entry')->name('prototypes.journal-entry.')->group(function () {
    $entry = fn () => require resource_path('prototypes/journal-entry.php');

    // Side-by-side comparison: both directions at phone and desktop widths.
    Route::get('/', fn () => view('prototypes.journal-entry.compare', ['entry' => $entry()]))
        ->name('compare');

    Route::get('/asset/{file}', function (string $file) {
        $path = storage_path('app/private/prototypes/'.$file);
        abort_unless(is_file($path), 404);

        return response()->file($path);
    })->where('file', '[a-z0-9\-]+\.(jpg|m4a)')->name('asset');

    Route::get('/{direction}', fn (string $direction) => view(
        'prototypes.journal-entry.'.$direction,
        ['entry' => $entry(), 'direction' => $direction],
    ))->whereIn('direction', ['notebook', 'photo'])->name('show');
});
