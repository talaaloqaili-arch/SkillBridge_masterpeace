<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Shared\ChatbotController;
use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'sendContact'])
    ->middleware('throttle:5,1')
    ->name('contact.send');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/how-it-works', [PageController::class, 'how'])->name('how');
Route::get('/assistant', [PageController::class, 'assistant'])->name('assistant');
Route::get('/explore', [PageController::class, 'exploreRedirect'])->name('explore.skills');
Route::get('/skills/categories/{categorySlug}', [ExploreController::class, 'category'])
    ->where('categorySlug', '[a-z0-9-]+')
    ->name('skills.categories.show');
Route::get('/listings', [PageController::class, 'listingsRedirect'])->name('listings.browse');
Route::get('/listings/{listing}', [ExploreController::class, 'show'])->whereNumber('listing')->name('listings.show');
Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
Route::get('/chatbot/conversations/{conversation}', [ChatbotController::class, 'history'])
    ->whereNumber('conversation')->name('chatbot.history');
Route::post('/chatbot/message', [ChatbotController::class, 'send'])->name('chatbot.message');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/admin/login', [AdminLoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AdminLoginController::class, 'store'])->name('admin.login.store');
    Route::get('/forgot-password', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:10,1')->name('auth.google.callback');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware(['auth', 'role:student'])->name('logout');
Route::post('/admin/logout', [AdminLoginController::class, 'destroy'])->middleware(['auth', 'role:admin'])->name('admin.logout');

/*
|--------------------------------------------------------------------------
| Shared signed-in routes (students and admins)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', User\DashboardController::class)->middleware('role:student')->name('dashboard');

    Route::get('/settings', [User\AccountController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/email', [User\AccountController::class, 'updateEmail'])->name('settings.email');
    Route::put('/settings/password', [User\AccountController::class, 'updatePassword'])->name('settings.password');
    Route::delete('/settings', [User\AccountController::class, 'destroy'])->name('settings.destroy');

    Route::get('/notifications', [User\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [User\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [User\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [User\NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/exchanges/{exchange}', [User\ExchangeController::class, 'show'])->whereNumber('exchange')->name('exchanges.show');
    Route::post('/reports', [User\ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');
});

/*
|--------------------------------------------------------------------------
| Student dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:student'])->group(function () {
    Route::get('/profile', [User\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [User\ProfileController::class, 'update'])->name('profile.update');

    Route::get('/my-skills', [User\UserSkillController::class, 'index'])->name('my-skills.index');
    Route::get('/my-skills/learning', [User\UserSkillController::class, 'learning'])->name('my-skills.learning');
    Route::post('/my-skills', [User\UserSkillController::class, 'store'])->name('my-skills.store');
    Route::put('/my-skills/{userSkill}', [User\UserSkillController::class, 'update'])->name('my-skills.update');
    Route::delete('/my-skills/{userSkill}', [User\UserSkillController::class, 'destroy'])->name('my-skills.destroy');

    Route::get('/availability', [User\AvailabilityController::class, 'index'])->name('availability.index');

    Route::get('/my-listings', [User\ListingController::class, 'index'])->name('listings.mine');
    Route::get('/my-listings/create', [User\ListingController::class, 'create'])->name('listings.create');
    Route::post('/my-listings', [User\ListingController::class, 'store'])->name('listings.store');
    Route::get('/my-listings/{listing}/edit', [User\ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/my-listings/{listing}', [User\ListingController::class, 'update'])->name('listings.update');
    Route::patch('/my-listings/{listing}/toggle', [User\ListingController::class, 'toggle'])->name('listings.toggle');
    Route::delete('/my-listings/{listing}', [User\ListingController::class, 'destroy'])->name('listings.destroy');

    Route::get('/students/matches', [User\StudentController::class, 'matches'])->name('students.matches');
    Route::get('/students', [User\StudentController::class, 'index'])->name('students.index');
    Route::get('/students/{user}', [User\StudentController::class, 'show'])->name('students.show');

    Route::post('/listings/{listing}/exchanges', [User\ExchangeController::class, 'store'])->middleware('throttle:20,1')->name('exchanges.store');
    Route::post('/exchanges/{exchange}/payment/checkout', [User\StripePaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('payments.checkout');
    Route::get('/payments/success', [User\StripePaymentController::class, 'success'])->name('payments.success');
    Route::get('/payments/cancel', [User\StripePaymentController::class, 'cancel'])->name('payments.cancel');
    Route::get('/exchanges/requests', [User\ExchangeController::class, 'requests'])->name('exchanges.requests');
    Route::get('/exchanges/active', [User\ExchangeController::class, 'active'])->name('exchanges.active');
    Route::patch('/exchanges/{exchange}/accept', [User\ExchangeController::class, 'accept'])->name('exchanges.accept');
    Route::patch('/exchanges/{exchange}/reject', [User\ExchangeController::class, 'reject'])->name('exchanges.reject');
    Route::patch('/exchanges/{exchange}/complete', [User\ExchangeController::class, 'complete'])->name('exchanges.complete');
    Route::patch('/exchanges/{exchange}/cancel', [User\ExchangeController::class, 'cancel'])->name('exchanges.cancel');

    Route::get('/sessions', [User\SessionController::class, 'index'])->name('sessions.index');
    Route::post('/sessions/{session}/credits', [User\CreditRequestController::class, 'store'])->name('sessions.credits.store');
    Route::post('/exchanges/{exchange}/sessions', [User\SessionController::class, 'store'])->name('sessions.store');
    Route::patch('/sessions/{session}/accept', [User\SessionController::class, 'accept'])->name('sessions.accept');
    Route::patch('/sessions/{session}/reject', [User\SessionController::class, 'reject'])->name('sessions.reject');
    Route::put('/sessions/{session}', [User\SessionController::class, 'update'])->name('sessions.update');
    Route::patch('/sessions/{session}/cancel', [User\SessionController::class, 'cancel'])->name('sessions.cancel');
    Route::patch('/sessions/{session}/complete', [User\SessionController::class, 'complete'])->name('sessions.complete');

    Route::get('/messages', [User\MessageController::class, 'index'])->name('messages.index');
    Route::post('/exchanges/{exchange}/messages', [User\MessageController::class, 'store'])->middleware('throttle:30,1')->name('messages.store');

    Route::get('/reviews', [User\ReviewController::class, 'index'])->name('reviews.index');
    Route::post('/exchanges/{exchange}/reviews', [User\ReviewController::class, 'store'])->name('reviews.store');

    Route::get('/roadmaps', [User\RoadmapController::class, 'index'])->name('roadmaps.index');
    Route::post('/roadmaps', [User\RoadmapController::class, 'store'])->middleware('throttle:10,1')->name('roadmaps.store');
    Route::get('/roadmaps/{roadmap}', [User\RoadmapController::class, 'show'])->name('roadmaps.show');
    Route::delete('/roadmaps/{roadmap}', [User\RoadmapController::class, 'destroy'])->name('roadmaps.destroy');
});

/*
|--------------------------------------------------------------------------
| Admin dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
    Route::get('/', Admin\DashboardController::class)->name('home');

    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::resource('categories', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('skills', Admin\SkillController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/listings', [Admin\ListingController::class, 'index'])->name('listings.index');
    Route::patch('/listings/{listing}/toggle', [Admin\ListingController::class, 'toggle'])->name('listings.toggle');
    Route::delete('/listings/{listing}', [Admin\ListingController::class, 'destroy'])->name('listings.destroy');

    Route::get('/exchanges', [Admin\ExchangeController::class, 'index'])->name('exchanges.index');
    Route::get('/exchanges/{exchange}', [Admin\ExchangeController::class, 'show'])->name('exchanges.show');
    Route::put('/exchanges/{exchange}', [Admin\ExchangeController::class, 'update'])->name('exchanges.update');

    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');
    Route::patch('/payments/{payment}/approve', [Admin\PaymentController::class, 'approve'])->name('payments.approve');
    Route::patch('/payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');

    Route::get('/sessions', [Admin\SessionController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/{session}', [Admin\SessionController::class, 'show'])->name('sessions.show');
    Route::patch('/sessions/{session}', [Admin\SessionController::class, 'update'])->name('sessions.update');

    Route::get('/reports/analytics', [Admin\ReportController::class, 'analytics'])->name('reports.analytics');
    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
    Route::put('/reports/{report}', [Admin\ReportController::class, 'update'])->name('reports.update');

    Route::get('/credits', [Admin\CreditRequestController::class, 'index'])->name('credits.index');
    Route::patch('/credits/{creditRequest}', [Admin\CreditRequestController::class, 'update'])->name('credits.update');

    Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
});
