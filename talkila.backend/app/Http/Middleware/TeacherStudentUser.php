<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TeacherStudentUser
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $loggedUser = auth()->user();

        if (empty($loggedUser)) {
            return redirect()->route('login');
        }

        $userRole = $loggedUser->userRole();

        if ($userRole != 'Admin') {
            return $next($request);
        } else {
            return redirect()->route('login');
        }
    }
}
