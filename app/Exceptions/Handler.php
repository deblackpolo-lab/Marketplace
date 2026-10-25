<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use App\Http\Middleware\AuthenticationResponseHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
        'token',
        'current_password',
        'oldpassword',
        'newpassword',
        'confirmpass',
        'confirm',
        'code',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable  $exception
     * @return void
     *
     * @throws \Throwable
     */
    public function report(Throwable $exception)
    {
        // The native routing pipeline reports exceptions before outer middleware sees them.
        // Authentication failures must not log URLs, SQL bindings, tokens or traces.
        if ($this->isAuthenticationRequest()) {
            return;
        }

        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $exception
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $exception)
    {
        if ($this->isAuthenticationRequest($request)) {
            if ($exception instanceof ValidationException || $exception instanceof AuthenticationException) {
                return AuthenticationResponseHeaders::protect(parent::render($request, $exception));
            }

            $exception = $this->prepareException($exception);
            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 503;

            return AuthenticationResponseHeaders::protect(response(__('authstage16.unavailable'), $status,
                $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : []));
        }

        // Denied legacy/API entry points need no error view or storefront data composer.
        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 403) {
            return AuthenticationResponseHeaders::protect(response(__('authstage16.unavailable'), 403));
        }

        return parent::render($request, $exception);
    }

    private function isAuthenticationRequest(?Request $request = null): bool
    {
        if ($request === null && $this->container->bound('request')) {
            $request = $this->container->make('request');
        }

        if (!$request instanceof Request) {
            return false;
        }

        $route = $request->route();

        return str_starts_with($route?->getActionName() ?? '', 'App\\Http\\Controllers\\Auth\\')
            || in_array('auth.headers', $route?->gatherMiddleware() ?? [], true);
    }

    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if (!$this->isAuthenticationRequest($request)) {
            return parent::unauthenticated($request, $exception);
        }

        if ($this->shouldReturnJson($request, $exception)) {
            return response()->json(['message' => __('authstage16.unavailable')], 401);
        }

        $admin = in_array('admin', $exception->guards(), true)
            || in_array('auth:admin', $request->route()?->gatherMiddleware() ?? [], true);

        return redirect()->route($admin ? 'Login' : 'client');
    }
}
