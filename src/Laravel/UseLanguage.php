<?php

namespace Pixavel\Laravel;

use Closure;
use Illuminate\Http\Request;

/** Answers in the language the phone asks for, when it is one of `pixavel.languages`. */
class UseLanguage
{
    public function handle(Request $request, Closure $next): mixed
    {
        $languages = array_values((array) config('pixavel.languages'));
        if ($languages !== []) {
            $asked = $request->query('lang');
            if (is_string($asked)) {
                $request->headers->set('Accept-Language', $asked);
            }
            app()->setLocale((string) $request->getPreferredLanguage($languages));
        }

        return $next($request);
    }
}
