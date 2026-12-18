<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up', then: function () {
    \Illuminate\Support\Facades\Route::get('/ready', \App\Http\Controllers\ReadinessController::class)
        ->middleware(\App\Http\Middleware\PrivateResponse::class)->name('ready');
 })
 ->withMiddleware(function (Middleware $middleware) {
    $middleware->prependToGroup('web', \App\Http\Middleware\PrivateResponse::class);
    $middleware->alias(['role' => \App\Http\Middleware\Role::class]);
 })
 ->withExceptions(function (Exceptions $exceptions) { $exceptions->dontFlash(['identity','spouse_identity','phone','disability_detail','chronic_detail','notes','prior_aid_org']); $exceptions->dontReport([\Illuminate\Database\QueryException::class]); })
 ->create();
