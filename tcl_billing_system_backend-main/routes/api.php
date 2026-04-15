<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RoleController;
use App\Http\Controllers\Auth\PermissionController;
use App\Http\Controllers\SubscriptionTypeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BillingProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ContentCategoryController;
use App\Http\Controllers\PricingRuleController;
use App\Http\Controllers\PpvPurchaseController;
use App\Http\Controllers\AdvertController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ReportController;

Route::prefix('v1')->group(function () {
    // Public routes (no authentication required)
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/customers/register', [AuthController::class, 'registerCustomer']);
    Route::post('/customers/login', [AuthController::class, 'loginCustomer']);

    // Change password route (requires authentication - user can change their own password)
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // GePG webhook – public, no auth (GePG server calls this)
    Route::post('/payments/callback', [PaymentController::class, 'callback']);
    Route::post('/payments/reconciliation', [PaymentController::class, 'reconciliation']);
    // Protected routes - using permission-based access control
    // User Registration
    Route::middleware(['permission:users.create'])->post('/register', [AuthController::class, 'register']);

    // User Management Routes
    Route::middleware(['permission:users.view'])->get('/users', [UserController::class, 'index']);
    Route::middleware(['permission:users.view'])->get('/users/{id}', [UserController::class, 'show']);
    Route::middleware(['permission:users.update'])->put('/users/{id}', [UserController::class, 'update']);
    Route::middleware(['permission:users.delete'])->delete('/users/{id}', [UserController::class, 'destroy']);
    Route::middleware(['permission:users.update'])->post('/users/{id}/activate', [UserController::class, 'activate']);
    Route::middleware(['permission:users.update'])->post('/users/{id}/deactivate', [UserController::class, 'deactivate']);
    Route::middleware(['permission:users.update'])->post('/users/{id}/reset-password', [UserController::class, 'resetPassword']);

    // Role Management Routes
    Route::middleware(['permission:roles.create'])->post('/roles', [RoleController::class, 'create']);
    Route::middleware(['permission:roles.view'])->get('/roles', [RoleController::class, 'index']);
    Route::middleware(['permission:roles.update'])->put('/roles/{id}', [RoleController::class, 'update']);
    Route::middleware(['permission:roles.delete'])->delete('/roles/{id}', [RoleController::class, 'destroy']);

    // Permission Management Routes
    Route::middleware(['permission:permissions.view'])->get('/permissions', [PermissionController::class, 'index']);
    Route::middleware(['permission:permissions.create'])->post('/permissions', [PermissionController::class, 'store']);
    Route::middleware(['permission:permissions.view'])->get('/permissions/{id}', [PermissionController::class, 'show']);
    Route::middleware(['permission:permissions.update'])->put('/permissions/{id}', [PermissionController::class, 'update']);
    Route::middleware(['permission:permissions.delete'])->delete('/permissions/{id}', [PermissionController::class, 'destroy']);

    // Assign permissions to role
    Route::middleware(['permission:permissions.assign'])->post('/roles/{roleId}/permissions', [PermissionController::class, 'assignToRole']);
    Route::middleware(['permission:permissions.view'])->get('/roles/{roleId}/permissions', [PermissionController::class, 'getRolePermissions']);

    // Subscription Type Management Routes
    Route::middleware(['permission:subscription-types.view'])->get('/subscription-types', [SubscriptionTypeController::class, 'index']);
    Route::middleware(['permission:subscription-types.create'])->post('/subscription-types', [SubscriptionTypeController::class, 'store']);
    Route::middleware(['permission:subscription-types.view'])->get('/subscription-types/{id}', [SubscriptionTypeController::class, 'show']);
    Route::middleware(['permission:subscription-types.update'])->put('/subscription-types/{id}', [SubscriptionTypeController::class, 'update']);
    Route::middleware(['permission:subscription-types.delete'])->delete('/subscription-types/{id}', [SubscriptionTypeController::class, 'destroy']);

    // Billing profiles (Phase 1)
    Route::middleware(['permission:billing-profiles.view'])->get('/billing-profiles', [BillingProfileController::class, 'index']);
    Route::middleware(['permission:billing-profiles.create'])->post('/billing-profiles', [BillingProfileController::class, 'store']);
    Route::middleware(['permission:billing-profiles.view'])->get('/billing-profiles/{id}', [BillingProfileController::class, 'show']);
    Route::middleware(['permission:billing-profiles.update'])->put('/billing-profiles/{id}', [BillingProfileController::class, 'update']);

    // Payments (Phase 1)
    Route::middleware(['permission:payments.initiate'])->post('/payments/initiate', [PaymentController::class, 'initiate']);
    Route::middleware(['permission:payments.view'])->get('/payments', [PaymentController::class, 'index']);
    Route::middleware(['permission:payments.view'])->get('/payments/{id}', [PaymentController::class, 'show']);
    Route::middleware(['permission:payments.retry'])->post('/payments/{id}/retry', [PaymentController::class, 'retry']);

    // Subscriptions (Phase 1)
    Route::middleware(['permission:subscriptions.view'])->get('/subscriptions', [SubscriptionController::class, 'index']);
    Route::middleware(['permission:subscriptions.create'])->post('/subscriptions', [SubscriptionController::class, 'store']);
    Route::middleware(['permission:subscriptions.view'])->get('/subscriptions/{id}', [SubscriptionController::class, 'show']);

    // Invoices & Receipts (Phase 1)
    Route::middleware(['permission:invoices.view'])->get('/invoices', [InvoiceController::class, 'index']);
    Route::middleware(['permission:invoices.view'])->get('/invoices/{id}', [InvoiceController::class, 'show']);
    Route::middleware(['permission:invoices.view'])->get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf']);
    Route::middleware(['permission:receipts.view'])->get('/receipts', [ReceiptController::class, 'index']);
    Route::middleware(['permission:receipts.view'])->get('/receipts/{id}', [ReceiptController::class, 'show']);
    Route::middleware(['permission:receipts.view'])->get('/receipts/{id}/pdf', [ReceiptController::class, 'pdf']);

    // Billing history (payments for a billing profile)
    Route::middleware(['permission:billing-profiles.view'])->get('/billing-profiles/{id}/payments', function ($id) {
        $profile = \App\Models\BillingProfile::with('user')->findOrFail($id);
        $payments = $profile->payments()->with(['invoice', 'receipt'])->latest()->get();
        return response()->json(['success' => true, 'data' => $payments]);
    });

    // Phase 2: Content Categories & Pricing
    Route::middleware(['permission:content-categories.view'])->get('/content-categories', [ContentCategoryController::class, 'index']);
    Route::middleware(['permission:content-categories.create'])->post('/content-categories', [ContentCategoryController::class, 'store']);
    Route::middleware(['permission:content-categories.view'])->get('/content-categories/{id}', [ContentCategoryController::class, 'show']);
    Route::middleware(['permission:content-categories.update'])->put('/content-categories/{id}', [ContentCategoryController::class, 'update']);
    Route::middleware(['permission:content-categories.delete'])->delete('/content-categories/{id}', [ContentCategoryController::class, 'destroy']);

    Route::middleware(['permission:pricing-rules.view'])->get('/pricing-rules', [PricingRuleController::class, 'index']);
    Route::middleware(['permission:pricing-rules.create'])->post('/pricing-rules', [PricingRuleController::class, 'store']);
    Route::middleware(['permission:pricing-rules.view'])->get('/pricing-rules/{id}', [PricingRuleController::class, 'show']);
    Route::middleware(['permission:pricing-rules.update'])->put('/pricing-rules/{id}', [PricingRuleController::class, 'update']);
    Route::middleware(['permission:pricing-rules.delete'])->delete('/pricing-rules/{id}', [PricingRuleController::class, 'destroy']);

    // Phase 2: PPV
    Route::middleware(['permission:ppv-purchases.view'])->get('/ppv-purchases', [PpvPurchaseController::class, 'index']);
    Route::middleware(['permission:ppv-purchases.view'])->get('/ppv-purchases/{id}', [PpvPurchaseController::class, 'show']);
    Route::middleware(['permission:ppv-purchases.create'])->post('/ppv-purchases/initiate', [PpvPurchaseController::class, 'initiate']);

    // Phase 2: Adverts
    Route::middleware(['permission:adverts.view'])->get('/adverts', [AdvertController::class, 'index']);
    Route::middleware(['permission:adverts.view'])->get('/adverts/{id}', [AdvertController::class, 'show']);
    Route::middleware(['permission:adverts.create'])->post('/adverts', [AdvertController::class, 'store']);
    Route::middleware(['permission:adverts.update'])->put('/adverts/{id}', [AdvertController::class, 'update']);

    // Phase 2: Promotions
    Route::middleware(['permission:promotions.view'])->get('/promotions', [PromotionController::class, 'index']);
    Route::middleware(['permission:promotions.create'])->post('/promotions', [PromotionController::class, 'store']);
    Route::middleware(['permission:promotions.view'])->get('/promotions/{id}', [PromotionController::class, 'show']);
    Route::middleware(['permission:promotions.update'])->put('/promotions/{id}', [PromotionController::class, 'update']);
    Route::middleware(['permission:promotions.delete'])->delete('/promotions/{id}', [PromotionController::class, 'destroy']);

    // Phase 3: Refunds
    Route::middleware(['permission:refunds.view'])->get('/refunds', [RefundController::class, 'index']);
    Route::middleware(['permission:refunds.create'])->post('/refunds', [RefundController::class, 'store']);
    Route::middleware(['permission:refunds.view'])->get('/refunds/{id}', [RefundController::class, 'show']);
    Route::middleware(['permission:refunds.approve'])->post('/refunds/{id}/approve', [RefundController::class, 'approve']);
    Route::middleware(['permission:refunds.approve'])->post('/refunds/{id}/reject', [RefundController::class, 'reject']);

    // Phase 3: Reports
    Route::middleware(['permission:reports.view'])->get('/reports/revenue', [ReportController::class, 'revenue']);
    Route::middleware(['permission:reports.view'])->get('/reports/transactions', [ReportController::class, 'transactions']);
    Route::middleware(['permission:reports.view'])->get('/reports/subscriptions', [ReportController::class, 'subscriptions']);
    Route::middleware(['permission:reports.view'])->get('/reports/user-payment-history', [ReportController::class, 'userPaymentHistory']);
    Route::middleware(['permission:reports.view'])->get('/reports/reconciliation', [ReportController::class, 'reconciliation']);
});
