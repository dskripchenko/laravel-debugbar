<?php

declare(strict_types=1);

namespace Dskripchenko\LaravelDebugbar\Http\Middleware;

use Closure;
use Dskripchenko\LaravelDebugbar\Debugbar;
use Dskripchenko\LaravelDebugbar\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profiles the request and, for a viewer with the right, tags the response
 * with its id and puts the widget into HTML pages. The viewer is checked after
 * the request ran, because the user may only be known by then (a login).
 */
final class CollectRequest
{
    public function __construct(private readonly Debugbar $debugbar) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->debugbar->handles($request)) {
            /** @var Response */
            return $next($request);
        }

        $this->debugbar->start();
        /** @var Response $response */
        $response = $next($request);

        if (! $this->debugbar->access()->can(Access::VIEW, $request)) {
            return $response;
        }

        $done = $this->debugbar->finish($request, $response);
        $response->headers->set('X-Debugbar-Id', $done['id']);
        $this->inject($response, $done['id']);

        return $response;
    }

    private function assetVersion(): string
    {
        return substr((string) md5_file(__DIR__.'/../../../resources/dist/debugbar.js'), 0, 10);
    }

    private function inject(Response $response, string $id): void
    {
        if (! $response instanceof HttpResponse || $response->isRedirection()) {
            return;
        }
        if (! str_contains((string) $response->headers->get('Content-Type', ''), 'text/html')) {
            return;
        }
        $content = $response->getContent();
        if (! is_string($content) || ($at = strripos($content, '</body>')) === false) {
            return;
        }

        $path = '/'.trim((string) config('debugbar.path'), '/');
        $data = [
            'id' => $id,
            'base' => url($path),
            'csrf' => csrf_token(),
        ];
        $json = htmlspecialchars((string) json_encode($data, JSON_UNESCAPED_SLASHES), ENT_QUOTES);
        $tag = '<script src="'.e(url($path.'/assets/debugbar.js').'?v='.$this->assetVersion()).'" data-debugbar="'.$json.'" defer></script>';

        $response->setContent(substr($content, 0, $at).$tag.substr($content, $at));
    }
}
