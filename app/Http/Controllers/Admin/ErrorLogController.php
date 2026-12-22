<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ErrorLog;

class ErrorLogController extends Controller
{
    public function index()
    {
        return view('layout.admin.errors', ['log' => ErrorLog::recent()]);
    }
}
