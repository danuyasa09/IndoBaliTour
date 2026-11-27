<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HotelTransferController;

use App\Http\Controllers\TestimonyController;

use App\Http\Controllers\AuthController;

Route::get('/', function () {
    $tours       = \App\Models\Tour::take(3)->get();
    $testimonies = \App\Models\Testimony::where('is_approved', true)->latest()->take(3)->get();
    $albums      = \App\Models\Album::with('fotos')->where('status', 'Show')->orderBy('date', 'desc')->get();
    $videos      = \App\Models\Video::where('status', 'Show')->orderBy('date', 'desc')->take(3)->get();
    return view('welcome', compact('tours', 'testimonies', 'albums', 'videos'));
})->name('tour.index');

Route::middleware('guest')->group(function () {
    Route::get('/admin-login', [AuthController::class, 'login'])->name('login');
    Route::post('/admin-login', [AuthController::class, 'authenticate'])->name('login.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::post('/testimony', [TestimonyController::class, 'store'])->name('testimony.store')->middleware('throttle:5,1');

use App\Http\Controllers\BookingController;
Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store')->middleware('throttle:10,1');

use App\Http\Controllers\TeamController;
Route::get('/our-team', [TeamController::class, 'index'])->name('team.index');
Route::post('/our-team/apply', [TeamController::class, 'storeApplication'])->name('team.apply')->middleware('throttle:5,1');

// Custom Admin Panel Routes
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TourController as AdminTourController;
use App\Http\Controllers\Admin\CarController as AdminCarController;
use App\Http\Controllers\Admin\TestimonyController as AdminTestimonyController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\VideoController as AdminVideoController;
use App\Http\Controllers\Admin\AlbumController as AdminAlbumController;
use App\Http\Controllers\Admin\AirportController as AdminAirportController;
use App\Http\Controllers\Admin\HotelTransferController as AdminHotelTransferController;
use App\Http\Controllers\Admin\JobApplicationController as AdminJobApplicationController;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/upload-image', [DashboardController::class, 'uploadImage'])->name('upload_image');
    Route::resource('users', \App\Http\Controllers\Admin\UserController::class)->only(['index', 'edit', 'update']);
    
    Route::resource('tours', AdminTourController::class);
    Route::patch('tours/{tour}/status', [AdminTourController::class, 'toggleStatus'])->name('tours.toggleStatus');

    Route::resource('cars', AdminCarController::class);
    Route::patch('cars/{car}/status', [AdminCarController::class, 'toggleStatus'])->name('cars.toggleStatus');

    Route::resource('fun_activities', \App\Http\Controllers\Admin\FunActivityController::class);
    Route::patch('fun_activities/{fun_activity}/status', [\App\Http\Controllers\Admin\FunActivityController::class, 'toggleStatus'])->name('fun_activities.toggleStatus');
    
    Route::resource('testimonies', AdminTestimonyController::class)->except(['create', 'store']);
    Route::patch('testimonies/{testimony}/approve', [AdminTestimonyController::class, 'approve'])->name('testimonies.approve');

    Route::resource('blogs', AdminBlogController::class);
    Route::patch('blogs/{blog}/status', [AdminBlogController::class, 'toggleStatus'])->name('blogs.toggleStatus');

    Route::resource('videos', AdminVideoController::class);
    Route::patch('videos/{video}/status', [AdminVideoController::class, 'toggleStatus'])->name('videos.toggleStatus');

    Route::resource('albums', AdminAlbumController::class);
    Route::patch('albums/{album}/status', [AdminAlbumController::class, 'toggleStatus'])->name('albums.toggleStatus');
    Route::post('albums/{album}/photos', [AdminAlbumController::class, 'storePhoto'])->name('albums.photos.store');
    Route::delete('albums/{album}/photos/{photo}', [AdminAlbumController::class, 'destroyPhoto'])->name('albums.photos.destroy');

    Route::resource('airports', AdminAirportController::class);
    Route::patch('airports/{airport}/status', [AdminAirportController::class, 'toggleStatus'])->name('airports.toggleStatus');

    Route::resource('hotel_transfers', AdminHotelTransferController::class);
    Route::patch('hotel_transfers/{hotel_transfer}/status', [AdminHotelTransferController::class, 'toggleStatus'])->name('hotel_transfers.toggleStatus');

    Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('bookings/{booking}/print', [BookingController::class, 'print'])->name('bookings.print');
    Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.updateStatus');
    Route::delete('bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');

    Route::get('job-applications', [AdminJobApplicationController::class, 'index'])->name('job_applications.index');
    Route::get('job-applications/{application}', [AdminJobApplicationController::class, 'show'])->name('job_applications.show');
    Route::patch('job-applications/{application}/status', [AdminJobApplicationController::class, 'updateStatus'])->name('job_applications.updateStatus');
    Route::delete('job-applications/{application}', [AdminJobApplicationController::class, 'destroy'])->name('job_applications.destroy');

    // ==========================================
    // Buku Kas Keuangan (Uang Masuk & Keluar)
    // ==========================================
    Route::prefix('finance')->name('finance.')->group(function () {
        // Halaman Landing Kategori Keuangan (Tour, Fun Activity, Transfer, Mobil)
        Route::get('/kategori', [\App\Http\Controllers\Admin\Finance\FinanceCategoryController::class, 'index'])->name('kategori');

        // Halaman 1: Keuangan Umum
        Route::get('/', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'general'])->name('general');
        Route::get('/general', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'general'])->name('general.alias');
        Route::get('/index', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'general'])->name('index');
        Route::get('/dashboard', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'general'])->name('dashboard');
        
        // Halaman 2: Keuangan Program (Tour, Mobil, Transfer)
        Route::get('/programs', [\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class, 'index'])->name('programs.index');
        Route::get('/programs/print', [\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class, 'print'])->name('programs.print');
        Route::get('/programs/create', [\App\Http\Controllers\Admin\Finance\ProgramCreationController::class, 'create'])->name('programs.create');
        Route::post('/programs', [\App\Http\Controllers\Admin\Finance\ProgramCreationController::class, 'store'])->name('programs.store');

        // Riwayat Semua Transaksi
        Route::get('/transactions', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'transactions'])->name('transactions');

        // Fitur Kas Masuk & Kas Keluar
        Route::get('/cashbook', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'transactions'])->name('cashbook.index');
        Route::get('/cashbook/create', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'create'])->name('cashbook.create');
        Route::post('/cashbook', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'store'])->name('cashbook.store');
        Route::get('/cashbook/{transaction}/edit', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'edit'])->name('cashbook.edit');
        Route::put('/cashbook/{transaction}', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'update'])->name('cashbook.update');
        Route::delete('/cashbook/{transaction}', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'destroy'])->name('cashbook.destroy');
        Route::get('/cashbook/export', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'export'])->name('cashbook.export');
        Route::get('/cashbook/print', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'print'])->name('cashbook.print');
        Route::get('/cashbook/{transaction}/invoice', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'invoice'])->name('cashbook.invoice');
        Route::get('/cashbook/{transaction}/receipt', [\App\Http\Controllers\Admin\Finance\CashBookController::class, 'receipt'])->name('cashbook.receipt');

        // Manajemen Jenis Transaksi (Kategori Uang Masuk & Keluar)
        Route::get('/categories', [\App\Http\Controllers\Admin\Finance\FinancialCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [\App\Http\Controllers\Admin\Finance\FinancialCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [\App\Http\Controllers\Admin\Finance\FinancialCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [\App\Http\Controllers\Admin\Finance\FinancialCategoryController::class, 'destroy'])->name('categories.destroy');

        // Rincian Kas Per Tour & Laporan Laba/Rugi Otomatis
        Route::get('/tours', [\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class, 'index'])->defaults('programType', 'tour')->name('tours.index');
        Route::get('/tours/{id}', [\App\Http\Controllers\Admin\Finance\TourFinanceController::class, 'show'])->name('tours.show');
        Route::get('/tours/{id}/print', [\App\Http\Controllers\Admin\Finance\TourFinanceController::class, 'print'])->name('tours.print');

        // Rincian Kas Per Mobil & Laporan Laba/Rugi Armada
        Route::get('/cars', [\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class, 'index'])->defaults('programType', 'mobil')->name('cars.index');
        Route::get('/cars/{id}', [\App\Http\Controllers\Admin\Finance\CarFinanceController::class, 'show'])->name('cars.show');
        Route::get('/cars/{id}/print', [\App\Http\Controllers\Admin\Finance\CarFinanceController::class, 'print'])->name('cars.print');

        // Rincian Kas Per Transfer & Laporan Laba/Rugi Transfer
        Route::get('/transfers', [\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class, 'index'])->defaults('programType', 'transfer')->name('transfers.index');
        Route::get('/transfers/{type}/{id}', [\App\Http\Controllers\Admin\Finance\TransferFinanceController::class, 'show'])->name('transfers.show');
        Route::get('/transfers/{type}/{id}/print', [\App\Http\Controllers\Admin\Finance\TransferFinanceController::class, 'print'])->name('transfers.print');

        // Rincian Kas Per Fun Activity & Laporan Laba/Rugi
        Route::get('/activities', [\App\Http\Controllers\Admin\Finance\ProgramFinanceController::class, 'index'])->defaults('programType', 'activity')->name('activities.index');
        Route::get('/activities/{id}', [\App\Http\Controllers\Admin\Finance\ActivityFinanceController::class, 'show'])->name('activities.show');
        Route::get('/activities/{id}/print', [\App\Http\Controllers\Admin\Finance\ActivityFinanceController::class, 'print'])->name('activities.print');

        // Pending Pembayaran & Piutang (DP & Belum Bayar)
        Route::get('/receivables', [\App\Http\Controllers\Admin\Finance\ReceivableController::class, 'index'])->name('receivables.index');
        Route::post('/receivables', [\App\Http\Controllers\Admin\Finance\ReceivableController::class, 'store'])->name('receivables.store');
        Route::post('/receivables/{id}/pay', [\App\Http\Controllers\Admin\Finance\ReceivableController::class, 'pay'])->name('receivables.pay');
        Route::delete('/receivables/{id}', [\App\Http\Controllers\Admin\Finance\ReceivableController::class, 'destroy'])->name('receivables.destroy');
    });
});

Route::get('/tour', function () {
    return redirect()->route('tour.index');
});


Route::get('/tour/car_rental', function () {
    $cars = \App\Models\Car::all();
    return view('tour.services.car_rental', compact('cars'));
})->name('car_rental');

Route::get('/tour/contact', function () {
    $pengaturan = \App\Models\Pengaturan::first();
    return view('tour.pages.contact', compact('pengaturan'));
})->name('contact');


Route::get('/tour/hotel_transfer', [HotelTransferController::class, 'index'])->name('hotel_transfer');

Route::get('/tour/airport_transfer',    function () {
    $airports = \App\Models\Airport::where('status', 'Show')->get();
    return view('tour.transfers.airport', compact('airports'));
})->name('airport_transfer');

Route::get('/tour/experience', function () {
    $testimonies = \App\Models\Testimony::where('is_approved', true)->latest()->get();
    $albums = \App\Models\Album::with('fotos')->where('status', 'Show')->orderBy('date', 'desc')->get();
    $videos = \App\Models\Video::where('status', 'Show')->orderBy('date', 'desc')->get();
    return view('tour.pages.experience', compact('testimonies', 'albums', 'videos'));
})->name('experience');

Route::get('/tour/detail/{slug}', function ($slug) {
    $tour = \App\Models\Tour::where('slug', $slug)->firstOrFail();
    $related_tours = \App\Models\Tour::where('slug', '!=', $slug)->take(3)->get();
    return view('tour.packages.detail', compact('tour', 'related_tours'));
})->name('detail');

Route::get('/tour/package_tour', function () {
    $tours = \App\Models\Tour::all();
    return view('tour.packages.index', compact('tours'));
})->name('package_tour');

Route::get('/tour/fun_activity', function () {
    $activities = \App\Models\Funactivity::where('status', 'Show')->get();
    return view('tour.activities.index', compact('activities'));
})->name('fun_activity');

Route::get('/tour/fun_activity/{id}', function ($id) {
    // Funactivity might have string id or we can use slug if preferred, but user just said "id". 
    // The model says public $incrementing = false; maybe it doesn't have an auto-incrementing ID?
    // Let's check if the primary key is 'id' or not. Usually it's 'id'.
    // If not, maybe use slug. But let's use id for now and fall back to slug if needed.
    // Let's use where('id', $id) or where('slug', $id)
    $activity = \App\Models\Funactivity::where('id', $id)->orWhere('slug', $id)->firstOrFail();
    $related_activities = \App\Models\Funactivity::where('status', 'Show')->where('id', '!=', $activity->id)->take(3)->get();
    return view('tour.activities.show', compact('activity', 'related_activities'));
})->name('fun_activity.show');

use App\Http\Controllers\BlogController;

Route::get('/tour/blog_event', [BlogController::class, 'index'])->name('blog_event');
Route::get('/tour/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/components', function () {
    return view('components.testimoni');
});

Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['id', 'en'])) {
        session()->put('locale', $locale);
    }
    return redirect()->back();
})->name('lang.switch');
