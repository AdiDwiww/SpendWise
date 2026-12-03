<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $data = $this->reportService->getUserDashboardData($user);

        return view('dashboard.index', $data);
    }
}
