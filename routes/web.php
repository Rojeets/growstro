<?php

use App\Http\Controllers\Api\KitchenApiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KitchenDisplayController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('orders', OrderController::class)->except(['edit', 'update', 'destroy']);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');

    Route::get('kitchen', [KitchenDisplayController::class, 'index'])->name('kitchen.display');
    Route::post('kitchen/orders/{order}/start', [KitchenDisplayController::class, 'startPreparing'])->name('kitchen.start');
    Route::post('kitchen/orders/{order}/ready', [KitchenDisplayController::class, 'markReady'])->name('kitchen.ready');
    Route::post('kitchen/orders/{order}/complete', [KitchenDisplayController::class, 'markCompleted'])->name('kitchen.complete');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('orders/{order}/pay', [PaymentController::class, 'initiate'])->name('payments.initiate');
    Route::get('payment/esewa/success', [PaymentController::class, 'esewaCallback'])->name('payments.esewa.success');
    Route::get('payment/esewa/failure', [PaymentController::class, 'esewaFailure'])->name('payments.esewa.failure');
    Route::get('payment/khalti/verify', [PaymentController::class, 'khaltiCallback'])->name('payments.khalti.verify');
    Route::post('payments/{payment}/confirm-cash', [PaymentController::class, 'confirmCash'])->name('payments.confirm-cash');
});

Route::prefix('api')->group(function () {
    Route::get('kitchen/orders', [KitchenApiController::class, 'activeOrders'])->name('api.kitchen.orders');
});

Route::get('/menu', [CustomerPortalController::class, 'menu'])->name('customer.menu');
Route::post('/order', [CustomerPortalController::class, 'placeOrder'])->name('customer.place-order');
Route::get('/order/{order}/track', [CustomerPortalController::class, 'track'])->name('customer.track');
Route::get('/customer/orders/{order}/track-api', [CustomerPortalController::class, 'trackApi'])->name('customer.track-api');
