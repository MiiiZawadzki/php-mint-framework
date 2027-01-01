<?php

declare(strict_types=1);

namespace Mint\Core\Http\Middleware;

use Mint\Core\Http\Csrf;
use Mint\Core\Http\MiddlewareInterface;
use Mint\Core\Http\Request;
use Mint\Core\Http\Response;

/**
 * Middleware that blocks forms sent from other sites.
 * Returns 403 if a request that can change data has no valid CSRF token.
 */
readonly class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private Csrf     $csrf,
        private Response $response,
    )
    {
    }

    /**
     * @param Request $request
     * @param callable $next
     * @return void
     */
    public function handle(Request $request, callable $next): void
    {
        $onlyReads = in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'], true);

        if (!$onlyReads && !$this->csrf->isValid($request)) {
            $this->response->setStatusCode(403);
            echo 'This page has expired. <a href="/">Go to the home page</a> and try again.';
            return;
        }

        $next();
    }
}
