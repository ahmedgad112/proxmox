<?php

use App\Http\Controllers\Admin\CephController as AdminCephController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\NodeController as AdminNodeController;
use App\Http\Controllers\Admin\VMController as AdminVMController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\ProvisioningController;
use App\Http\Controllers\User\UserResourcesController;
use App\Http\Controllers\User\VMDetailsController;
use App\Http\Controllers\VMController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/builder', function () {
    return view('builder');
})->name('builder');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.perform');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.perform');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function () {
        if (request()->user()->hasVerifiedEmail()) {
            return redirect()->route('user.dashboard');
        }

        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->intended(route('user.dashboard').'?verified=1');
    })->middleware(['signed'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'تم إرسال رابط تحقق جديد إلى بريدك الإلكتروني.');
    })->middleware('throttle:6,1')->name('verification.send');

    Route::get('/profile', function () {
        return view('user.profile');
    })->name('user.profile');

    Route::get('/support', function () {
        return view('user.support');
    })->name('user.support');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/checkout', function (Request $request) {
        $order = [
            'kind' => $request->query('kind', 'vm'),
            'ram' => (int) $request->query('ram', 4),
            'cpu' => (int) $request->query('cpu', 2),
            'disk' => (int) $request->query('disk', 40),
            'os' => $request->query('os', 'ubuntu'),
            'storage_type' => $request->query('storage_type', 'ssd'),
            'monthly' => (float) $request->query('monthly', 0),
        ];

        return view('checkout', ['order' => $order]);
    })->name('checkout');

    Route::post('/provision/start', [ProvisioningController::class, 'handleProvisioning'])->name('provision.start');

    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');

    Route::get('/vm/{node}/{vmid}', [VMDetailsController::class, 'show'])
        ->where(['node' => '[a-zA-Z0-9._-]+', 'vmid' => '[0-9]+'])
        ->name('vm.details');

    Route::get('/vm/{node}/{vmid}/metrics', [VMDetailsController::class, 'metrics'])
        ->where(['node' => '[a-zA-Z0-9._-]+', 'vmid' => '[0-9]+'])
        ->name('vm.metrics');

    Route::post('/vm/{vmid}/control/{action}', [VMController::class, 'changeStatus'])
        ->whereNumber('vmid')
        ->whereIn('action', ['start', 'stop', 'reboot', 'shutdown'])
        ->name('vm.control');

    Route::get('/instances', [UserResourcesController::class, 'instances'])->name('user.instances');

    Route::get('/containers', [UserResourcesController::class, 'containers'])->name('user.containers');

    Route::get('/storage', [UserResourcesController::class, 'storage'])->name('user.storage');

    Route::get('/hostings', [UserResourcesController::class, 'hostings'])->name('user.hostings');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/nodes', [AdminNodeController::class, 'index'])->name('admin.nodes');

    Route::get('/ceph', [AdminCephController::class, 'index'])->name('admin.ceph');

    Route::get('/users', function () {
        return view('admin.users');
    })->name('admin.users');

    Route::get('/vms', [AdminVMController::class, 'index'])->name('admin.vms');
    Route::post('/vms/sync', [AdminVMController::class, 'sync'])->name('admin.vms.sync');

    Route::get('/logs', function () {
        return view('admin.logs');
    })->name('admin.logs');

    Route::get('/settings', function () {
        return view('admin.settings');
    })->name('admin.settings');
});



// Test mail
Route::get('/test-mail', function () {
    try {
        Mail::raw('إزيك يا إبراهيم، لو شايف الرسالة دي يبقى الربط مع Mailtrap شغال 100%!', function ($message) {
            $message->to('test@example.com')->subject('اختبار مشروع Zero Down Network');
        });
        return "✅ تم إرسال الإيميل بنجاح! افتح Mailtrap وشوف الـ Inbox حالاً.";
    } catch (\Exception $e) {
        return "❌ فشل الإرسال. الخطأ هو: <br><br> <pre>" . $e->getMessage() . "</pre>";
    }
});