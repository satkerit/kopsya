<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\DevLoginController;
use App\Livewire\Accounting\GeneralLedger;
use App\Livewire\Accounting\JournalIndex;
use App\Livewire\Accounting\ReversalRequestForm;
use App\Livewire\Admin\BranchIndex as AdminBranchIndex;
use App\Livewire\Admin\RoleIndex as AdminRoleIndex;
use App\Livewire\Admin\UserIndex as AdminUserIndex;
use App\Livewire\Closing\ShuDistributionPanel;
use App\Livewire\Dashboard\DashboardIndex;
use App\Livewire\Financing\ApplicationForm;
use App\Livewire\Financing\ApprovalQueue;
use App\Livewire\Financing\DisbursementForm;
use App\Livewire\Financing\InstallmentCashier;
use App\Livewire\Financing\InstallmentSimulator;
use App\Livewire\Financing\ProductIndex as FinancingProductIndex;
use App\Livewire\Member\MemberIndex;
use App\Livewire\Parameters\ParameterIndex;
use App\Livewire\Reports\ReportDashboard;
use App\Livewire\Saving\AccountIndex as SavingAccountIndex;
use App\Livewire\Saving\BilyetView;
use App\Livewire\Saving\ProductIndex as SavingProductIndex;
use App\Livewire\Teller\PassbookView;
use App\Livewire\Teller\TellerWorkstation;
use App\Livewire\Teller\TransactionSlip;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    if (! app()->isProduction()) {
        Route::post('/dev/login-as/{role}', DevLoginController::class)->name('dev.login-as');
    }
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'session.idle'])->group(function (): void {
    Route::get('/dashboard', DashboardIndex::class)->name('dashboard');

    Route::middleware('branch.selected')->group(function (): void {
        Route::get('/members', MemberIndex::class)->name('members.index');
        Route::get('/saving-products', SavingProductIndex::class)->name('saving-products.index');
        Route::get('/saving-accounts', SavingAccountIndex::class)->name('saving-accounts.index');
        Route::get('/saving-accounts/{account}/bilyet', BilyetView::class)->name('saving-accounts.bilyet');
        Route::get('/financing-products', FinancingProductIndex::class)->name('financing-products.index');
        Route::get('/parameters', ParameterIndex::class)->name('parameters.index');
        Route::get('/reports', ReportDashboard::class)->name('reports.dashboard');

        Route::prefix('accounting')->name('accounting.')->group(function (): void {
            Route::get('/journals', JournalIndex::class)->name('journals');
            Route::get('/journals/{journal}/{date}/reverse', ReversalRequestForm::class)->name('journals.reverse');
            Route::get('/ledger', GeneralLedger::class)->name('ledger');
        });

        Route::prefix('teller')->name('teller.')->group(function (): void {
            Route::get('/', TellerWorkstation::class)->name('index');
            Route::get('/passbook/{account}', PassbookView::class)->name('passbook');
            Route::get('/slip/{transaction}/{date?}', TransactionSlip::class)->name('slip');
        });

        Route::prefix('financing')->name('financing.')->group(function (): void {
            Route::get('/apply', ApplicationForm::class)->name('apply');
            Route::get('/simulate', InstallmentSimulator::class)->name('simulate');
            Route::get('/approvals', ApprovalQueue::class)->name('approvals');
            Route::get('/disburse', DisbursementForm::class)->name('disburse');
            Route::get('/cashier', InstallmentCashier::class)->name('cashier');
        });

        Route::get('/closing/shu', ShuDistributionPanel::class)->name('closing.shu');

        Route::prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/users', AdminUserIndex::class)->name('users.index');
            Route::get('/roles', AdminRoleIndex::class)->name('roles.index');
            Route::get('/branches', AdminBranchIndex::class)->name('branches.index');
        });
    });
});
