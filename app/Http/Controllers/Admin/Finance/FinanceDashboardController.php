<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Services\FinancialService;
use Illuminate\Http\Request;

class FinanceDashboardController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    public function index(Request $request)
    {
        $data = $this->financialService->getDashboardMetrics();
        return view('admin.finance.dashboard', compact('data'));
    }
}

