<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Spatie\FlareClient\Flare;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @return void
     *
     * @throws \Exception
     */
    public function report(Throwable $exception)
    {
        parent::report($exception);
        if (app()->bound(Flare::class) && $this->shouldReport($exception)) {
            $flare = app(Flare::class);

            // Add user context if available
            if (Auth::check()) {
                $flare->context('user', [
                    'id' => Auth::id(),
                    // 'name' => Auth::user()->name,
                    'email' => Auth::user()->email,

                ]);
            } else {
                $flare->context('user', [
                    'id' => null,
                    // 'name' => Auth::user()->name,
                    'email' => 'GUEST_USER',
                ]);
            }

            $flare->context('request', [
                'ip' => request()->ip(),
                'url' => request()->fullUrl(),
            ]);

            $flare->report($exception);
        }

        Log::channel('flare')->error('Exception caught', [
            'exception' => $exception,
            'url' => request()->url(),
            'ip' => Request::ip(),
        ]);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     *
     * @throws \Throwable
     */
    public function render($request, Throwable $exception)
    {
        if ($request->route() && $request->route()->getPrefix() == '/secure-panel') {
            return parent::render($request, $exception);
        }

        $selected_domain = $this->__getDomain();
        if (($selected_domain != 'ca') && ($selected_domain != 'us')) {
            $selected_domain = 'ca';
        }
        $locale = $this->__getLocale($request);

        // If Language Segment is empty redirected to home
        $selected_language = $request->segment(2);
        if ($selected_language == '') {
            return redirect()->route('home', [$selected_domain, $locale]);
        }

        // If the segment after language is empty
        if ($request->segment(3) == '') {
            return redirect()->route('home', [$selected_domain, $locale]);
        }

        if ($request->get('trackingNo') != '') {
            return redirect()->to(route('page.track', [$selected_domain, 'locale' => $locale]).'?trackingNo='.$request->get('trackingNo'));
        }

        if ($this->isHttpException($exception)) {
            if ($exception->getStatusCode() == 404) {
                // \Log::info("Got Error 404::".$exception->getStatusCode().$exception->getMessage());
                return redirect()->route('404_not_found', [$selected_domain, 'locale' => $locale]);
                // return response()->view('errors.503', [$selected_domain,'locale'=> $locale], 503);
            }

            if ($exception instanceof MethodNotAllowedHttpException) {
                return redirect()->route('404_not_found', [$selected_domain, 'locale' => $locale]);
            }

            if ($exception instanceof \Illuminate\Session\TokenMismatchException) {
                return redirect()->route('front-login', [$selected_domain, 'locale' => $locale]);
            }

            if ($exception->getStatusCode() == 500) {
                return response()->view('errors.500', [$selected_domain, 'locale' => $locale], 500);
            }

            if ($exception->getStatusCode() == 503) {
                return response()->view('errors.503', [$selected_domain, 'locale' => $locale], 503);
            }
        }

        return parent::render($request, $exception);
    }

    private function __getDomain()
    {
        // Get Domain from Session
        $selected_domain = \session()->get('selected_domain');
        if ($selected_domain == '') {
            // Get Domain according to Selected Country from Cookie
            if (\Cookie::get('selected_store') == 'CAD') {
                $selected_domain = 'ca';
            } elseif (\Cookie::get('selected_store') == 'USD') {
                $selected_domain = 'us';
            } elseif (\App\Helpers\AppHelper::getVisitorCountryISO() == 'US') {
                $selected_domain = 'us';
            } else {
                $selected_domain = 'ca';
            }
        }

        return $selected_domain;
    }

    // As session does not present here
    private function __getLocale($request)
    {
        if ($request->segment(2) == '' || ! in_array($request->segment(2), ['en', 'fr', 'spa', 'cmn', 'vi', 'pan', 'tgl'])) {
            if ($request->cookie('locale_cookie') != '') {
                return $request->cookie('locale_cookie');
            } else {
                return 'en';
            }
        } else {
            return $request->segment(2);
        }
    }
}
