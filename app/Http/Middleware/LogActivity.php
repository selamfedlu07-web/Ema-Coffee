<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    /**
     * Log API requests to activity_logs table.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() && $request->isMethod('post') && $response->isSuccessful()) {
            ActivityLog::create([
                'user_id'     => $request->user()->id,
                'action'      => 'api_request',
                'description' => "{$request->method()} {$request->path()}",
                'properties'  => [
                    'method' => $request->method(),
                    'path'   => $request->path(),
                    'status' => $response->getStatusCode(),
                ],
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        }

        return $response;
    }
}
