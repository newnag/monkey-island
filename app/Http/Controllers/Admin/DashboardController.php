<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CacheService;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', CacheService::getDashboardSnapshot());
    }
}
