<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Services\FinancialService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialAccountController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    public function index(Request $request)
    {
        $query = FinancialAccount::query();

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $accounts = $query->orderBy('code')->paginate(20)->withQueryString();

        return view('admin.finance.accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('admin.finance.accounts.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:financial_accounts,code',
            'name' => 'required|string|max:191',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'category' => 'nullable|string|max:100',
            'opening_balance' => 'required|numeric',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $account = FinancialAccount::create($validated);

        $this->financialService->log('create', 'FinancialAccount', $account->id, null, $account->toArray());

        return redirect()->route('admin.finance.accounts.index')
            ->with('success', "Akun '{$account->name}' ({$account->code}) berhasil ditambahkan.");
    }

    public function edit(FinancialAccount $account)
    {
        return view('admin.finance.accounts.edit', compact('account'));
    }

    public function update(Request $request, FinancialAccount $account)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:financial_accounts,code,' . $account->id,
            'name' => 'required|string|max:191',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'category' => 'nullable|string|max:100',
            'opening_balance' => 'required|numeric',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $oldValues = $account->toArray();
        $account->update($validated);

        $this->financialService->log('update', 'FinancialAccount', $account->id, $oldValues, $account->toArray());

        return redirect()->route('admin.finance.accounts.index')
            ->with('success', "Akun '{$account->name}' berhasil diperbarui.");
    }

    public function destroy(FinancialAccount $account)
    {
        if ($account->transactions()->exists()) {
            return redirect()->route('admin.finance.accounts.index')
                ->with('error', "Akun '{$account->name}' memiliki riwayat transaksi jurnal. Tidak dapat dihapus untuk menjaga integritas pembukuan.");
        }

        $oldValues = $account->toArray();
        $account->delete();

        $this->financialService->log('delete', 'FinancialAccount', $account->id, $oldValues, null);

        return redirect()->route('admin.finance.accounts.index')
            ->with('success', "Akun '{$account->name}' berhasil dihapus.");
    }

    public function export(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="chart-of-accounts-' . date('Y-m-d') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF"); // BOM for Excel UTF-8
            fputcsv($handle, ['Kode Akun', 'Nama Akun', 'Tipe', 'Kategori', 'Saldo Awal', 'Saldo Berjalan', 'Status']);

            FinancialAccount::orderBy('code')->chunk(100, function ($accounts) use ($handle) {
                foreach ($accounts as $acc) {
                    fputcsv($handle, [
                        $acc->code,
                        $acc->name,
                        $acc->type_label,
                        $acc->category ?? '-',
                        $acc->opening_balance,
                        $acc->current_balance,
                        $acc->is_active ? 'Aktif' : 'Nonaktif',
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }
}

