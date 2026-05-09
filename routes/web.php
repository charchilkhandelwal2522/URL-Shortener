<?php

use Illuminate\Support\Facades\Route;
use App\Enums\Role;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ShortUrlController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\MemberPanelController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login.form');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login.form');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();
        if ($user->role === Role::SuperAdmin->value) {
            return redirect()->route('super-admin.panel');
        }
        if ($user->role === Role::Admin->value) {
            return redirect()->route('admin.panel');
        }
        if ($user->role === Role::Member->value) {
            return redirect()->route('member.panel');
        }

        $canCreateShortUrl = in_array($user->role, [Role::Sales->value, Role::Manager->value], true);
        $canSeeShortUrlList = ! in_array($user->role, [Role::SuperAdmin->value], true);

        return view('dashboard', compact('canCreateShortUrl', 'canSeeShortUrlList'));
    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/super-admin/panel', [SuperAdminController::class, 'panel'])->name('super-admin.panel');
    Route::post('/super-admin/clients/invite', [SuperAdminController::class, 'inviteClient'])->name('super-admin.clients.invite');
    Route::get('/super-admin/urls/download', [SuperAdminController::class, 'downloadUrls'])->name('super-admin.urls.download');
    Route::get('/admin/panel', [AdminPanelController::class, 'panel'])->name('admin.panel');
    Route::post('/admin/employees/invite', [AdminPanelController::class, 'inviteEmployee'])->name('admin.employees.invite');
    Route::post('/admin/urls/generate', [AdminPanelController::class, 'generateUrl'])->name('admin.urls.generate');
    Route::get('/admin/urls/download', [AdminPanelController::class, 'downloadUrls'])->name('admin.urls.download');
    Route::post('/admin/roles', [AdminPanelController::class, 'createRole'])->name('admin.roles.create');
    Route::post('/admin/roles/{role}/permissions', [AdminPanelController::class, 'updateRolePermissions'])->name('admin.roles.permissions.update');
    Route::post('/admin/roles/assign', [AdminPanelController::class, 'assignRole'])->name('admin.roles.assign');
    Route::get('/member/panel', [MemberPanelController::class, 'panel'])->name('member.panel');
    Route::post('/member/urls/generate', [MemberPanelController::class, 'generateUrl'])->name('member.urls.generate');
    Route::get('/member/urls/download', [MemberPanelController::class, 'downloadUrls'])->name('member.urls.download');

    Route::get('/short-urls', [ShortUrlController::class, 'index'])->name('short-urls.index');
    Route::post('/short-urls', [ShortUrlController::class, 'store'])->name('short-urls.store');
    Route::get('/s/{code}', [ShortUrlController::class, 'resolve'])->name('short-urls.resolve');

    Route::get('/invitations', [InvitationController::class, 'index'])->name('invitations.index');
    Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
});
