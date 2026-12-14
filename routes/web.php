<?php

use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminListingController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminTransactionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlacklistController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemListingController;
use App\Http\Controllers\ItemReturnController;
use App\Http\Controllers\ListingPhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SharingRequestController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// Landing page (outside every group)
Route::get('/', fn () => auth()->check() ? redirect()->route('home') : view('landing'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Browse
    Route::get('/explore', [ExploreController::class, 'index'])->name('explore.index');
    Route::get('/explore/{listing}', [ExploreController::class, 'show'])->name('explore.show');
    Route::get('/listing-photos/{photo}', [ListingPhotoController::class, 'show'])->name('photos.show');
    Route::get('/explore/{listing}/report/{target}', [ReportController::class, 'create'])
        ->where('target', 'owner|listing')
        ->name('reports.create');
    Route::post('/explore/{listing}/report/{target}', [ReportController::class, 'store'])
        ->where('target', 'owner|listing')
        ->name('reports.store');

    // Listings
    Route::resource('my-items', ItemListingController::class)
        ->parameters(['my-items' => 'listing'])
        ->names('listings');
    Route::post('/my-items/{listing}/publish', [ItemListingController::class, 'publish'])->name('listings.publish');

    // Requests
    Route::get('/explore/{listing}/request', [SharingRequestController::class, 'create'])->name('requests.create');
    Route::post('/explore/{listing}/request', [SharingRequestController::class, 'store'])->name('requests.store');
    Route::get('/requests', [SharingRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/{sharingRequest}', [SharingRequestController::class, 'show'])
        ->name('requests.show')
        ->missing(fn () => response()->view('requests.missing', status: 404));
    Route::post('/requests/{sharingRequest}/accept', [SharingRequestController::class, 'accept'])->name('requests.accept');
    Route::post('/requests/{sharingRequest}/reject', [SharingRequestController::class, 'reject'])->name('requests.reject');
    Route::delete('/requests/{sharingRequest}', [SharingRequestController::class, 'cancel'])->name('requests.cancel');

    // Transactions, return, reviews
    Route::get('/my-transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/my-transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/my-transactions/{transaction}/return', [ItemReturnController::class, 'store'])->name('returns.store');
    Route::get('/my-transactions/{transaction}/return', [ItemReturnController::class, 'show'])->name('returns.show');
    Route::post('/my-transactions/{transaction}/return/confirm', [ItemReturnController::class, 'confirm'])->name('returns.confirm');
    Route::get('/my-transactions/{transaction}/review', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/my-transactions/{transaction}/review', [ReviewController::class, 'store'])->name('reviews.store');

    // Profile and blacklist
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/blacklist', [BlacklistController::class, 'index'])->name('blacklist.index');
    Route::post('/blacklist/{user}', [BlacklistController::class, 'store'])->name('blacklist.store');
    Route::delete('/blacklist/{user}', [BlacklistController::class, 'destroy'])->name('blacklist.destroy');
});

Route::middleware(['auth', EnsureAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/reports/{status?}', [AdminReportController::class, 'index'])
        ->whereIn('status', ['all', 'pending', 'resolved'])
        ->name('reports.index');
    Route::get('/reports/{report}/evidence', [AdminReportController::class, 'downloadEvidence'])
        ->whereNumber('report')
        ->name('reports.evidence');
    Route::post('/reports/{report}/dismiss', [AdminReportController::class, 'dismiss'])
        ->whereNumber('report')
        ->name('reports.dismiss');
    Route::post('/reports/{report}/remove-listing', [AdminReportController::class, 'removeListing'])
        ->whereNumber('report')
        ->name('reports.remove-listing');
    Route::post('/reports/{report}/suspend-user', [AdminReportController::class, 'suspendUser'])
        ->whereNumber('report')
        ->name('reports.suspend-user');
    Route::get('/reports/{report}', [AdminReportController::class, 'show'])
        ->whereNumber('report')
        ->name('reports.show');
    Route::get('/accounts', [AdminAccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts/{user}/suspend', [AdminAccountController::class, 'suspend'])->name('accounts.suspend');
    Route::post('/accounts/{user}/reactivate', [AdminAccountController::class, 'reactivate'])->name('accounts.reactivate');
    Route::post('/accounts/{user}/remove', [AdminAccountController::class, 'remove'])->name('accounts.remove');
    Route::get('/listings', [AdminListingController::class, 'index'])->name('listings.index');
    Route::get('/listings/{listing}', [AdminListingController::class, 'show'])->name('listings.show');
    Route::post('/listings/{listing}/remove', [AdminListingController::class, 'remove'])->name('listings.remove');
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [AdminTransactionController::class, 'show'])->name('transactions.show');
});
