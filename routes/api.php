<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FirebaseController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserController;

// Firebase routes (legacy)
Route::get('/firebase', [FirebaseController::class, 'getData']);
Route::post('/firebase', [FirebaseController::class, 'addData']);
Route::put('/firebase/{id}', [FirebaseController::class, 'updateData']);
Route::delete('/firebase/{id}', [FirebaseController::class, 'deleteData']);

// Authentication routes (public)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('/profile', [AuthController::class, 'profile'])->middleware('auth:sanctum');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->middleware('auth:sanctum');
    Route::put('/change-password', [AuthController::class, 'changePassword'])->middleware('auth:sanctum');
});

// Public routes (no authentication required)
Route::prefix('public')->group(function () {
    // Categories
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::get('/categories/active/with-products', [CategoryController::class, 'getActiveWithProducts']);
    
    // Products
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::get('/products/category/{categoryId}', [ProductController::class, 'getByCategory']);
});

// Protected routes (authentication required)
Route::middleware('auth:sanctum')->group(function () {
    
    // Categories management (admin only)
    Route::prefix('categories')->middleware('admin')->group(function () {
        Route::post('/', [CategoryController::class, 'store']);
        Route::put('/{id}', [CategoryController::class, 'update']);
        Route::delete('/{id}', [CategoryController::class, 'destroy']);
    });
    
    // Products management (admin only)
    Route::prefix('products')->middleware('admin')->group(function () {
        Route::post('/', [ProductController::class, 'store']);
        Route::put('/{id}', [ProductController::class, 'update']);
        Route::delete('/{id}', [ProductController::class, 'destroy']);
        Route::put('/{id}/stock', [ProductController::class, 'updateStock']);
    });
    
    // Orders
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->middleware('admin'); // Admin: all orders
        Route::post('/', [OrderController::class, 'store']); // Create order
        Route::get('/my-orders', [OrderController::class, 'myOrders']); // User: own orders
        Route::get('/{id}', [OrderController::class, 'show']); // View order details
        Route::put('/{id}', [OrderController::class, 'update'])->middleware('admin'); // Update order (admin)
        Route::delete('/{id}', [OrderController::class, 'destroy'])->middleware('admin'); // Delete order (admin)
        Route::put('/{id}/cancel', [OrderController::class, 'cancel']); // Cancel order
    });
    
    // User management (admin only)
    Route::prefix('users')->middleware('admin')->group(function () {
        Route::get('/', [UserController::class, 'index']); // List users with filters
        Route::get('/statistics', [UserController::class, 'statistics']); // User statistics
        Route::get('/{id}', [UserController::class, 'show']); // View user details
        Route::put('/{id}', [UserController::class, 'update']); // Update user
        Route::delete('/{id}', [UserController::class, 'destroy']); // Delete user
        Route::put('/{id}/toggle-status', [UserController::class, 'toggleStatus']); // Toggle active status
    });
});
