<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * The previous URL, but only when it points at this site (the Referer header
     * can be anything), with an optional #fragment.
     */
    protected function backUrl(string $fallback, string $fragment = ''): string
    {
        $previous = url()->previous($fallback);
        $appHost = parse_url(url('/'), PHP_URL_HOST);
        $url = parse_url($previous, PHP_URL_HOST) === $appHost ? strtok($previous, '#') : $fallback;

        return $url.($fragment !== '' ? '#'.$fragment : '');
    }
}
