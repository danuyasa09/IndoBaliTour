<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\FinancialSetting;
use App\Services\FinancialService;
use Illuminate\Http\Request;

class FinancialSettingController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    public function index()
    {
        $settings = FinancialSetting::all()->pluck('value', 'key');
        $cashAccounts = FinancialAccount::where('type', 'asset')->orderBy('code')->get();

        return view('admin.finance.settings.index', compact('settings', 'cashAccounts'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:191',
            'default_cash_account_id' => 'required|exists:financial_accounts,id',
            'transaction_prefix' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:10',
            'phone' => 'nullable|string|max:50',
        ]);

        $oldValues = FinancialSetting::all()->pluck('value', 'key')->toArray();

        foreach ($validated as $key => $val) {
            FinancialSetting::set($key, $val);
        }

        $this->financialService->log('UPDATE_SETTINGS', 'FinancialSetting', null, $oldValues, $validated);

        return redirect()->route('admin.finance.settings.index')
            ->with('success', 'Pengaturan modul keuangan berhasil diperbarui.');
    }
}

