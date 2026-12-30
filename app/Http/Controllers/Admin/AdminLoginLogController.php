<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoginAttempt;
use Inertia\Inertia;
use Inertia\Response;

class AdminLoginLogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/LoginLogs', [
            'attempts' => LoginAttempt::query()
                ->latest()
                ->limit(150)
                ->get([
                    'id',
                    'email',
                    'status',
                    'auth_method',
                    'failure_reason',
                    'ip_address',
                    'user_agent',
                    'created_at',
                ]),
        ]);
    }
}
