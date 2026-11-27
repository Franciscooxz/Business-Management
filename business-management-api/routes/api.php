<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\CurrencyController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\PurchaseOrderController;
// ERP Modules
use App\Http\Controllers\Api\ThirdParty\ThirdPartyController;
use App\Http\Controllers\Api\Accounting\PucAccountController;
use App\Http\Controllers\Api\Accounting\VoucherController;
use App\Http\Controllers\Api\Inventory\KardexController;
use App\Http\Controllers\Api\ElectronicInvoice\ElectronicInvoiceController;
use App\Http\Controllers\Api\ElectronicInvoice\DianResolutionController;
use App\Http\Controllers\Api\Treasury\BankAccountController;
use App\Http\Controllers\Api\Treasury\TreasuryMovementController;
use App\Http\Controllers\Api\Treasury\AccountsReceivableController;
use App\Http\Controllers\Api\Treasury\AccountsPayableController;
use App\Http\Controllers\Api\Payroll\EmployeeController;
use App\Http\Controllers\Api\Payroll\PayrollPeriodController;
use App\Http\Controllers\Api\Payroll\PayrollSettingController;
use App\Http\Controllers\Api\Tax\TaxConceptController;
use App\Http\Controllers\Api\Tax\TaxDeclarationController;
use App\Http\Controllers\Api\Tax\WithholdingController;
use App\Http\Controllers\Api\Reports\FinancialReportController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\Admin\CompanyController as AdminCompanyController;

// ── Rutas públicas ──────────────────────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login']);

// Registro deshabilitado — los usuarios los crea el super_admin desde el panel

// ── Rutas protegidas (autenticación + throttle general 60/min) ──────────────
Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {

    // Autenticación
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Monedas: catálogo compartido de tipos de cambio, no datos de una empresa.
    Route::get('currencies/base',             [CurrencyController::class, 'base']);
    Route::get('currencies/last-update',      [CurrencyController::class, 'lastUpdate']);
    Route::post('currencies/convert',         [CurrencyController::class, 'convert']);
    Route::post('currencies/update-rates',    [CurrencyController::class, 'updateRatesFromAPI']);
    Route::post('currencies/{id}/update-rate',[CurrencyController::class, 'updateRate']);
    Route::apiResource('currencies', CurrencyController::class);

    // =========================================================================
    // Operación y ERP — exigen empresa asignada y rechazan X-Company-Id ajeno
    // =========================================================================
    Route::middleware('company')->group(function () {

        // Dashboard
        Route::get('/dashboard',            [DashboardController::class, 'index']);
        Route::get('/dashboard/stats',      [DashboardController::class, 'stats']);
        Route::get('/dashboard/statistics', [DashboardController::class, 'statistics']);

        // Customers
        Route::get('customers/{id}/sales', [CustomerController::class, 'sales']);
        Route::apiResource('customers', CustomerController::class);

        // Suppliers
        Route::post('suppliers/{id}/attach-products', [SupplierController::class, 'attachProducts']);
        Route::delete('suppliers/{supplierId}/products/{productId}', [SupplierController::class, 'detachProduct']);
        Route::apiResource('suppliers', SupplierController::class);

        // Purchase Orders
        Route::post('purchase-orders/{id}/receive', [PurchaseOrderController::class, 'receive'])->middleware('permission:purchases.receive');
        Route::post('purchase-orders/{id}/cancel',  [PurchaseOrderController::class, 'cancel'])->middleware('permission:purchases.edit');
        Route::apiResource('purchase-orders', PurchaseOrderController::class)->except(['update']);

        // Sales
        Route::get('sales-statistics', [SaleController::class, 'statistics']);
        Route::post('sales/{id}/cancel', [SaleController::class, 'cancel'])->middleware('permission:sales.cancel');
        Route::apiResource('sales', SaleController::class)->except(['update']);

        // Categorías (todos pueden ver, solo admin puede crear/editar/eliminar)
        Route::get('/categories',      [CategoryController::class, 'index']);
        Route::get('/categories/{id}', [CategoryController::class, 'show']);

        Route::middleware('role:admin')->group(function () {
            Route::post('/categories',       [CategoryController::class, 'store']);
            Route::put('/categories/{id}',   [CategoryController::class, 'update']);
            Route::delete('/categories/{id}',[CategoryController::class, 'destroy']);
        });

        // Usuarios de la empresa (Solo Admin). El alta global sigue en /admin/users.
        Route::middleware('role:admin')->group(function () {
            Route::apiResource('users', UserController::class);
        });

        // Productos
        Route::get('products/export', [ProductController::class, 'export'])->middleware('permission:reports.export');
        Route::apiResource('products', ProductController::class);

        Route::middleware('role:admin')->group(function () {
            Route::get('products/trashed/list',    [ProductController::class, 'trashed']);
            Route::post('products/{id}/restore',   [ProductController::class, 'restore']);
            Route::delete('products/{id}/force',   [ProductController::class, 'forceDelete']);
        });

        // Movimientos de stock
        Route::get('products/{id}/stock-movements',  [StockMovementController::class, 'getProductMovements']);
        Route::post('products/{id}/stock-movements', [StockMovementController::class, 'createMovement'])->middleware('permission:inventory.adjust');

        Route::middleware('role:admin')->group(function () {
            Route::get('stock-movements',        [StockMovementController::class, 'index']);
            Route::get('stock-movements/export', [StockMovementController::class, 'export'])->middleware('permission:reports.export');
        });


        // ── TERCEROS ──────────────────────────────────────────────────────────
        Route::get('third-parties/search', [ThirdPartyController::class, 'search']);
        Route::apiResource('third-parties', ThirdPartyController::class);

        // ── CONTABILIDAD ──────────────────────────────────────────────────────
        Route::prefix('accounting')->group(function () {
            Route::get('puc/tree', [PucAccountController::class, 'tree']);
            Route::apiResource('puc', PucAccountController::class)->except(['destroy']);

            Route::post('vouchers/{voucher}/post',    [VoucherController::class, 'post'])->middleware('permission:accounting.post');
            Route::post('vouchers/{voucher}/reverse', [VoucherController::class, 'reverse'])->middleware('permission:accounting.post');
            Route::post('vouchers', [VoucherController::class, 'store'])->middleware('permission:accounting.create');
            Route::apiResource('vouchers', VoucherController::class)->except(['store', 'update', 'destroy']);
        });

        // ── INVENTARIO — KARDEX ───────────────────────────────────────────────
        Route::prefix('inventory')->group(function () {
            Route::get('kardex/{productId}',  [KardexController::class, 'show']);
            Route::get('movements',           [KardexController::class, 'index']);
            Route::post('movements',          [KardexController::class, 'store'])->middleware('permission:inventory.adjust');
            Route::get('movements/types',     [KardexController::class, 'types']);
            Route::get('stock-alerts',        [KardexController::class, 'stockAlerts']);
        });

        // ── FACTURACIÓN ELECTRÓNICA DIAN ──────────────────────────────────────
        Route::prefix('electronic-invoices')->group(function () {
            Route::get('stats', [ElectronicInvoiceController::class, 'stats']);

            Route::post('{electronicInvoice}/generate-xml', [ElectronicInvoiceController::class, 'generateXml']);
            Route::post('{electronicInvoice}/send',         [ElectronicInvoiceController::class, 'send']);
            Route::post('{electronicInvoice}/check-status', [ElectronicInvoiceController::class, 'checkStatus']);
            Route::post('{electronicInvoice}/cancel',       [ElectronicInvoiceController::class, 'cancel']);
            Route::get('{electronicInvoice}/download-xml',  [ElectronicInvoiceController::class, 'downloadXml']);

            Route::apiResource('/', ElectronicInvoiceController::class)
                ->parameters(['' => 'electronicInvoice'])
                ->except(['update']);
            Route::put('{electronicInvoice}', [ElectronicInvoiceController::class, 'update']);
        });

        Route::prefix('dian/resolutions')->group(function () {
            Route::post('{resolution}/activate', [DianResolutionController::class, 'activate']);
            Route::apiResource('/', DianResolutionController::class)
                ->parameters(['' => 'resolution']);
        });

        // ── TESORERÍA ─────────────────────────────────────────────────────────
        Route::prefix('treasury')->group(function () {
            Route::get('bank-accounts/{bankAccount}/movements', [BankAccountController::class, 'movements']);
            Route::get('bank-accounts/{bankAccount}/summary',   [BankAccountController::class, 'summary']);
            Route::apiResource('bank-accounts', BankAccountController::class);

            Route::get('movements/types',                   [TreasuryMovementController::class, 'types']);
            Route::get('movements/cash-flow',               [TreasuryMovementController::class, 'cashFlow']);
            Route::post('movements/{movement}/reverse',     [TreasuryMovementController::class, 'reverse'])->middleware('permission:treasury.edit');
            Route::post('movements',                        [TreasuryMovementController::class, 'store'])->middleware('permission:treasury.create');
            Route::apiResource('movements', TreasuryMovementController::class)->except(['store', 'update', 'destroy']);

            Route::get('accounts-receivable/aging',                              [AccountsReceivableController::class, 'aging']);
            Route::post('accounts-receivable/{accountsReceivable}/pay',          [AccountsReceivableController::class, 'pay'])->middleware('permission:treasury.create');
            Route::apiResource('accounts-receivable', AccountsReceivableController::class)->except(['update', 'destroy']);

            Route::get('accounts-payable/aging',                                 [AccountsPayableController::class, 'aging']);
            Route::post('accounts-payable/{accountsPayable}/pay',                [AccountsPayableController::class, 'pay'])->middleware('permission:treasury.create');
            Route::apiResource('accounts-payable', AccountsPayableController::class)->except(['update', 'destroy']);
        });

        // ── NÓMINA ────────────────────────────────────────────────────────────
        Route::prefix('payroll')->group(function () {
            Route::get('constants', [PayrollPeriodController::class, 'constants']);

            Route::post('settings/{setting}/activate', [PayrollSettingController::class, 'activate']);
            Route::apiResource('settings', PayrollSettingController::class)->except(['show']);

            Route::apiResource('employees', EmployeeController::class);

            Route::post('periods/{period}/calculate',        [PayrollPeriodController::class, 'calculate'])->middleware('permission:payroll.calculate');
            Route::patch('periods/{period}/items/{item}',    [PayrollPeriodController::class, 'updateItem']);
            Route::post('periods/{period}/cancel',           [PayrollPeriodController::class, 'cancel']);
            Route::apiResource('periods', PayrollPeriodController::class)->except(['update', 'destroy']);
        });

        // ── IMPUESTOS ─────────────────────────────────────────────────────────
        Route::prefix('taxes')->group(function () {
            Route::apiResource('concepts', TaxConceptController::class)->except(['show']);

            Route::get('withholding/summary',                    [WithholdingController::class, 'summary']);
            Route::get('withholding/certificate/{thirdPartyId}', [WithholdingController::class, 'certificate']);
            Route::get('withholding/exogenous',                  [WithholdingController::class, 'exogenous']);
            Route::apiResource('withholding', WithholdingController::class)->except(['show']);

            Route::post('declarations/{taxDeclaration}/calculate', [TaxDeclarationController::class, 'calculate']);
            Route::post('declarations/{taxDeclaration}/present',   [TaxDeclarationController::class, 'present']);
            Route::post('declarations/{taxDeclaration}/pay',       [TaxDeclarationController::class, 'pay']);
            Route::apiResource('declarations', TaxDeclarationController::class)->except(['update', 'destroy']);
        });

        // ── AUDITORÍA (solo admin) ────────────────────────────────────────────
        Route::middleware('role:admin')->prefix('audit-logs')->group(function () {
            Route::get('/',        [AuditLogController::class, 'index']);
            Route::get('/summary', [AuditLogController::class, 'summary']);
        });

        // ── REPORTES FINANCIEROS (throttle reducido: 20 req/min) ─────────────
        // Los reportes son queries pesadas; limitamos para proteger el servidor
        Route::prefix('reports')->middleware(['permission:reports.view', 'throttle:20,1'])->group(function () {
            Route::get('trial-balance',    [FinancialReportController::class, 'trialBalance']);
            Route::get('balance-sheet',    [FinancialReportController::class, 'balanceSheet']);
            Route::get('income-statement', [FinancialReportController::class, 'incomeStatement']);
            Route::get('general-ledger',   [FinancialReportController::class, 'generalLedger']);
            Route::get('journal',          [FinancialReportController::class, 'journal']);
            Route::get('financial-ratios', [FinancialReportController::class, 'financialRatios']);
        });

    }); // end middleware('company')

    // =========================================================================
    // PANEL DE ADMINISTRACIÓN — Solo super_admin
    // Gestión global del SaaS: empresas, usuarios, estadísticas
    // =========================================================================
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {

        // Estadísticas globales del SaaS
        Route::get('stats', [AdminCompanyController::class, 'stats']);

        // Gestión de empresas
        Route::post('companies/{id}/toggle-active', [AdminCompanyController::class, 'toggleActive']);
        Route::apiResource('companies', AdminCompanyController::class);

        // Gestión global de usuarios (todos, sin scope de empresa)
        Route::apiResource('users', UserController::class);

    }); // end middleware('role:super_admin')

});
