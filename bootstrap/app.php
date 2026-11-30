<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(
            prepend: [
                \App\Http\Middleware\ConfigurePortalSessionCookie::class,
            ],
            append: [
                \App\Http\Middleware\SetLocale::class,
            ],
        );
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $handleCsrfMismatch = function (\Illuminate\Http\Request $request) {
            $message = __('Your page session expired due to inactivity and has been refreshed. Please try submitting again.');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'csrf_token' => csrf_token(),
                ], 419);
            }

            if ($request->is('logout')) {
                return redirect()->route('login')->with('success', __('You have been safely signed out.'));
            }

            $previous = url()->previous();
            $target = $previous && $previous !== $request->fullUrl() ? $previous : route('login');

            return redirect()->to($target)
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->with('error', $message);
        };

        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request, \Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) use ($handleCsrfMismatch) {
            return $handleCsrfMismatch($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) use ($handleCsrfMismatch) {
            if ($e->getStatusCode() === 419) {
                return $handleCsrfMismatch($request);
            }

            if ($request->is('api/*')) {
                $msg = $e->getStatusCode() === 404 && $e->getPrevious() instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                    ? 'Resource not found.'
                    : ($e->getMessage() !== '' ? $e->getMessage() : 'Request could not be processed.');

                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], $e->getStatusCode());
            }

            return null;
        });

        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }

            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized action.',
                ], 403);
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Resource not found.',
                ], 404);
            }

            return response()->json([
                'success' => false,
                'message' => 'Internal server error.',
            ], 500);
        });
    })->create();

// When running in Vercel's read-only serverless environment, point Laravel writable storage to /tmp
if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL'])) {
    $tmpStorage = '/tmp/storage';
    foreach ([
        $tmpStorage,
        $tmpStorage . '/framework/views',
        $tmpStorage . '/framework/cache/data',
        $tmpStorage . '/framework/sessions',
        $tmpStorage . '/logs',
    ] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
    $app->useStoragePath($tmpStorage);
}

return $app;
