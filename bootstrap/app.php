<?php

use App\Exceptions\RefusedException;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireAdminTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleAccountForms;
use App\Http\Middleware\UseOwnAddress;
use App\Http\Middleware\UseVisitorAddress;
use App\Http\Middleware\VerifyPaystackWebhook;
use App\Support\Api\ApiErrors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // First, so everything after it sees the visitor and not Cloudflare.
        $middleware->prepend(UseVisitorAddress::class);
        // Only whether the visitor used https.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);

        $middleware->append(UseOwnAddress::class);
        $middleware->append(SecurityHeaders::class);
        // Changing the password signs out every other device.
        $middleware->authenticateSessions();
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            ThrottleAccountForms::class,
        ]);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'admin.two-factor' => RequireAdminTwoFactor::class,
            'paystack.webhook' => VerifyPaystackWebhook::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Refusals are answers, not faults.
        $exceptions->dontReport(RefusedException::class);
        $exceptions->render(fn (Throwable $e, Request $request) => ApiErrors::handles($request) ? ApiErrors::render($e, $request) : null);

        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            // Without this, going too fast opens a bare page over the form.
            if ($status === 429 && $request->header('X-Inertia')) {
                return back()->with('error', 'That was a lot in a short time. Please wait a little and try again.');
            }

            // With debug on, keep Laravel's own page for real errors.
            $branded = in_array($status, [403, 404], true)
                || (in_array($status, [500, 503], true) && ! config('app.debug'));

            if (! $branded || $request->expectsJson() || $request->is('api/*')) {
                return $response;
            }

            return Inertia::render('error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
