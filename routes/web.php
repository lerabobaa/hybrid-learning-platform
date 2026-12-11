<?php

use App\Enums\PlanItemType;
use App\Http\Controllers\Admin\AdminAccountController;
use App\Http\Controllers\Admin\EnrollmentPlanController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\SubjectPlanController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Student\PlanItemController;
use App\Http\Controllers\Student\SubjectController as StudentSubjectController;
use App\Http\Controllers\Student\TestController;
use App\Livewire\Admin;
use App\Livewire\Auth;
use App\Livewire\Student;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Students
|--------------------------------------------------------------------------
*/

Route::middleware('guest:web')->group(function () {
    Route::get('/login', Auth\Login::class)->name('login');
    Route::get('/register', Auth\Register::class)->name('register');
});

Route::middleware('auth:web')->group(function () {
    Route::get('/dashboard', Student\Dashboard::class)->name('dashboard');
    Route::get('/subjects/{subject}', [StudentSubjectController::class, 'show'])->name('subjects.show');
    Route::get('/subjects/{subject}/progress', [StudentSubjectController::class, 'progress'])->name('subjects.progress');
    Route::post('/subjects/{subject}/enroll', [StudentSubjectController::class, 'enroll'])->name('subjects.enroll');
    Route::post('/subjects/{subject}/plan/reset', [StudentSubjectController::class, 'resetPlan'])->name('subjects.plan.reset');
    foreach ([PlanItemType::Theory, PlanItemType::Practice] as $type) {
        Route::prefix("/subjects/{subject}/{$type->value}/{item}")->name("subjects.{$type->value}.")
            ->controller(PlanItemController::class)->whereNumber('item')->group(function () use ($type) {
                Route::get('/', 'show')->defaults('type', $type->value)->name('show');
                Route::post('/track', 'track')->defaults('type', $type->value)->name('track');
                Route::post('/complete', 'complete')->defaults('type', $type->value)->name('complete');

                if ($type === PlanItemType::Practice) {
                    Route::get('/progress', 'loadProgress')->name('progress.show');
                    Route::put('/progress', 'saveProgress')->name('progress.update');
                    Route::patch('/progress', 'saveProgress')->name('progress.scored');
                    Route::patch('/step', 'updatePracticeStep')->name('step.update');
                    Route::post('/restart', 'restartPractice')->name('restart');
                }
            });
    }
    Route::prefix('/subjects/{subject}/test/{item}')->whereNumber('item')->name('subjects.test.')
        ->controller(TestController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/start', 'start')->name('start');
            Route::patch('/attempt/{attempt}', 'update')->whereNumber('attempt')->name('update');
            Route::post('/attempt/{attempt}/finish', 'finish')->whereNumber('attempt')->name('finish');
        });
    Route::prefix('/lessons')->name('lessons')->group(function () {
        Route::get('/', Student\MathAi\Topics::class);
        Route::get('/{topic}', Student\MathAi\TopicShow::class)->name('.topic');
        Route::get('/{topic}/test', Student\MathAi\TopicTest::class)->name('.test');
        Route::get('/{topic}/{subtopic}', Student\MathAi\SubtopicShow::class)->scopeBindings()->name('.subtopic');
    });
    Route::get('/account', Student\Account::class)->name('account');
    Route::post('/logout', [LogoutController::class, 'student'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Administrators
|--------------------------------------------------------------------------
|
| Admins sign in on their own page and use the "admin" guard. Accounts are
| provisioned from the console or by an authenticated administrator.
|
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', Admin\Auth\Login::class)->middleware('guest:admin')->name('login');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('dashboard');
        Route::get('/students', Admin\Students::class)->name('students');
        Route::controller(AdminAccountController::class)->group(function () {
            Route::get('/settings', 'edit')->name('settings');
            Route::patch('/settings', 'update')->name('settings.update');
            Route::patch('/settings/password', 'updatePassword')->name('settings.password.update');

            Route::prefix('accounts')->name('accounts')->group(function () {
                Route::get('/', 'index');
                Route::get('/create', 'create')->name('.create');
                Route::post('/', 'store')->name('.store');
                Route::get('/{admin}/edit', 'edit')->whereNumber('admin')->name('.edit');
                Route::patch('/{admin}', 'update')->whereNumber('admin')->name('.update');
                Route::patch('/{admin}/password', 'updatePassword')->whereNumber('admin')->name('.password.update');
            });
        });
        Route::get('/subjects', [AdminSubjectController::class, 'index'])->name('subjects');
        Route::post('/subjects', [AdminSubjectController::class, 'store'])->name('subjects.store');
        Route::prefix('/subjects/{subject}/plan')->name('subjects.')->group(function () {
            Route::get('/', [SubjectPlanController::class, 'show'])->name('plan');
            Route::post('/topics', [SubjectPlanController::class, 'storeTopic'])->name('topics.store');
            Route::patch('/topics/{topic}', [SubjectPlanController::class, 'updateTopic'])->whereNumber('topic')->name('topics.update');
            Route::patch('/topics/{topic}/items/order', [SubjectPlanController::class, 'reorderItems'])->whereNumber('topic')->name('topics.items.reorder');
            Route::post('/theory/preview', [SubjectPlanController::class, 'previewTheory'])->name('theory.preview');
            Route::post('/theory/images', [SubjectPlanController::class, 'uploadImage'])->name('theory.images.store');

            foreach ([PlanItemType::Theory, PlanItemType::Practice, PlanItemType::Test] as $type) {
                Route::prefix($type->value)->name("{$type->value}.")->controller(SubjectPlanController::class)->group(function () use ($type) {
                    Route::get('/create', 'createItem')->defaults('type', $type->value)->name('create');
                    Route::post('/', 'storeItem')->defaults('type', $type->value)->name('store');
                    Route::get('/{item}/edit', 'editItem')->whereNumber('item')->defaults('type', $type->value)->name('edit');
                    Route::patch('/{item}', 'updateItem')->whereNumber('item')->defaults('type', $type->value)->name('update');
                });
            }

            Route::prefix('/enrollments/{enrollment}')->name('enrollments.')->controller(EnrollmentPlanController::class)->group(function () {
                Route::get('/', 'show')->whereNumber('enrollment')->name('show');
                Route::patch('/topics/{topic}', 'updateTopic')->whereNumber(['enrollment', 'topic'])->name('topics.update');
                Route::patch('/items/{item}', 'updateItem')->whereNumber(['enrollment', 'item'])->name('items.update');
            });
        });
        Route::prefix('/lessons')->name('lessons')->group(function () {
            Route::get('/', Admin\MathAi\Topics::class);
            Route::get('/{topic}', Admin\MathAi\TopicEdit::class)->name('.topic');
            Route::get('/{topic}/subtopics/create', Admin\MathAi\SubtopicForm::class)->name('.subtopics.create');
            Route::get('/{topic}/subtopics/{subtopic}', Admin\MathAi\SubtopicForm::class)->scopeBindings()->name('.subtopics.edit');
            Route::get('/{topic}/tasks/create', Admin\MathAi\TaskForm::class)->name('.tasks.create');
            Route::get('/{topic}/tasks/{task}', Admin\MathAi\TaskForm::class)->scopeBindings()->whereNumber('task')->name('.tasks.edit');
        });
        Route::get('/results', Admin\MathAi\Results::class)->name('results');
        Route::get('/results/{student}', Admin\MathAi\StudentResults::class)->whereNumber('student')->name('results.student');
        Route::post('/logout', [LogoutController::class, 'admin'])->name('logout');
    });
});
