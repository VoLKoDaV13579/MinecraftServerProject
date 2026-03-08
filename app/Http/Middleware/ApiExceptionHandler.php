<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiExceptionHandler
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->expectsJson() || !$response instanceof JsonResponse) {
            return $response;
        }

        if ($response->isServerError() || $response->isClientError()) {
            $data = $response->getData(true);

            if (!isset($data['success'])) {
                $response->setData(array_merge(['success' => false], $data));
            }
        }

        return $response;
    }
}
