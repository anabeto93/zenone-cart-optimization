<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $handler = new \App\Exceptions\ApiExceptionHandler;

        $exceptions->render(function (Throwable $e, Request $request) use ($handler) {
            if (! $handler->shouldReturnJson($request)) {
                return null;
            }

            foreach (\App\Exceptions\ApiExceptionHandler::$handlers as $class => $method) {
                if ($e instanceof $class) {
                    return $handler->$method($e, $request);
                }
            }

            return $handler->handleGeneric($e, $request);
        });
    })->create();
