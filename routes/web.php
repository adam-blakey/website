<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\Dashboard;

Route::get('/welcome', function () {
    return redirect('/');
})->name('welcome');

Route::get('/', function () {
    $latestTrack = \App\Models\MusicNowPlaying::getLatest();
    $randomPost = \App\Models\BlogPost::with('featuredMedia')->inRandomOrder()->first();
    $nextConcert = \App\Models\Concert::getNextConcert();

    return view('welcome', [
        'latestTrack' => $latestTrack,
        'randomPost' => $randomPost,
        'nextConcert' => $nextConcert
    ]);
})->name('index');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::view('/about/timeline', 'about.timeline')->name('about.timeline');
Route::view('/about/awards', 'about.awards')->name('about.awards');
Route::view('/about/qualifications', 'about.qualifications')->name('about.qualifications');
Route::view('/about/talks', 'about.talks')->name('about.talks');

Route::get('/interests', function() {
    return view('interests');
})->name('interests');

Route::get('/interests/music', function() {
    $concerts = \App\Models\Concert::upcoming()->get();
    return view('interests.music', ['concerts' => $concerts]);
})->name('interests.music');

Route::get('/interests/scouts', function() {
    return view('interests.scouts');
})->name('interests.scouts');

Route::get('/interests/software', function() {
    return view('interests.software');
})->name('interests.software');

Route::get('/now', function() {
    return view('now', [
        'latestTrack' => \App\Models\MusicNowPlaying::getLatest(),
        'programmingTime' => \App\Models\ProgrammingTime::getLatest(),
    ]);
})->name('now');

Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'submit'])->middleware('throttle:5,60,contact')->name('contact.submit');

// Blog routes
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{slug}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

// Editor routes
Route::get('/editor', [EditorController::class, 'show'])->name('editor.show');

Route::prefix('dashboard')->name('dashboard.')->middleware(['auth', 'throttle:30,1'])->group(function () {
    Route::get('/', Dashboard\OverviewController::class)->name('overview');
    Route::get('/schedule', Dashboard\ScheduleController::class)->name('schedule');
    Route::view('/two-factor', 'dashboard.two-factor')->middleware('password.confirm')->name('two-factor');
    Route::resource('posts', Dashboard\PostController::class)->except('show');
    Route::resource('concerts', Dashboard\ConcertController::class)->except('show');
});

// Sitemap
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\nSitemap: " . route('sitemap') . "\n")
    ->header('Content-Type', 'text/plain'))->name('robots');

// Fun.
Route::get('/brew-coffee', function() {
    $random = rand(0, 9);

    // Teapots are much more common than combined tea/coffee pots.
    if ($random == 0) {
        return response("200: I'm a combined tea/coffee pot and we have plenty coffee", 200);
    }
    elseif ($random == 1) {
        return response("503: Temporarily out of coffee", 503);
    }
    else {
        return response("418: I'm a teapot", 418);
    }
});
