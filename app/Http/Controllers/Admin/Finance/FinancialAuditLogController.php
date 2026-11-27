<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class FinancialAuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = FinancialAuditLog::with('user');

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($action = $request->input('action')) {
            $query->where('action', 'like', "%{$action}%");
        }

        if ($startDate = $request->input('start_date')) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate = $request->input('end_date')) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(25)->withQueryString();
        $users = User::orderBy('username')->get();

        return view('admin.finance.audit_logs.index', compact('logs', 'users'));
    }
}

