<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Finance\Tour;
use App\Services\FinancialService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialTransactionController extends Controller
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    public function index(Request $request)
    {
        $query = FinancialTransaction::with(['account', 'creator', 'tour']);

        if ($accountId = $request->input('account_id')) {
            $query->where('account_id', $accountId);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($startDate = $request->input('start_date')) {
            $query->whereDate('transaction_date', '>=', $startDate);
        }

        if ($endDate = $request->input('end_date')) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }

        if ($tourId = $request->input('tour_id')) {
            $query->where('tour_id', $tourId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhereHas('account', fn($aq) => $aq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            });
        }

        // Totals of current filtered set
        $totalDebit = (clone $query)->where('type', 'debit')->sum('amount');
        $totalCredit = (clone $query)->where('type', 'credit')->sum('amount');

        $transactions = $query->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $accounts = FinancialAccount::active()->orderBy('code')->get();
        $tours = Tour::select('id', 'title')->orderBy('title')->get();

        return view('admin.finance.transactions.index', compact(
            'transactions',
            'accounts',
            'tours',
            'totalDebit',
            'totalCredit'
        ));
    }

    public function create(Request $request)
    {
        $accounts = FinancialAccount::active()->orderBy('code')->get()->groupBy('type');
        $tours = Tour::select('id', 'title')->orderBy('title')->get();
        $nextNumber = $this->financialService->generateTransactionNumber();

        $defaultTourId = $request->input('tour_id');
        $defaultType = $request->input('type', 'debit');
        $defaultAccountId = $request->input('account_id');

        return view('admin.finance.transactions.create', compact(
            'accounts',
            'tours',
            'nextNumber',
            'defaultTourId',
            'defaultType',
            'defaultAccountId'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'account_id' => 'required|exists:financial_accounts,id',
            'type' => 'required|in:debit,credit',
            'amount' => 'required|numeric|min:0.01',
            'description' => ['required', 'string', 'max:60000', new \App\Rules\TransactionDescription],
            'reference' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100',
            'tour_id' => 'nullable|exists:tour,id',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('finance/attachments', 'public');
            $validated['attachment'] = $path;
        }

        $validated['transaction_number'] = $this->financialService->generateTransactionNumber();
        $validated['created_by'] = Auth::user()?->id;

        $transaction = FinancialTransaction::create($validated);

        $this->financialService->log('create', 'FinancialTransaction', $transaction->id, null, $transaction->toArray());

        return redirect()->route('admin.finance.transactions.index')
            ->with('success', "Transaksi '{$transaction->transaction_number}' berhasil dicatat.");
    }

    public function edit(FinancialTransaction $transaction)
    {
        $accounts = FinancialAccount::active()->orderBy('code')->get()->groupBy('type');
        $tours = Tour::select('id', 'title')->orderBy('title')->get();

        return view('admin.finance.transactions.edit', compact('transaction', 'accounts', 'tours'));
    }

    public function update(Request $request, FinancialTransaction $transaction)
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'account_id' => 'required|exists:financial_accounts,id',
            'type' => 'required|in:debit,credit',
            'amount' => 'required|numeric|min:0.01',
            'description' => ['required', 'string', 'max:60000', new \App\Rules\TransactionDescription],
            'reference' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100',
            'tour_id' => 'nullable|exists:tour,id',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($request->hasFile('attachment')) {
            if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
                Storage::disk('public')->delete($transaction->attachment);
            }
            $validated['attachment'] = $request->file('attachment')->store('finance/attachments', 'public');
        }

        $oldValues = $transaction->toArray();
        $transaction->update($validated);

        $this->financialService->log('update', 'FinancialTransaction', $transaction->id, $oldValues, $transaction->toArray());

        return redirect()->route('admin.finance.transactions.index')
            ->with('success', "Transaksi '{$transaction->transaction_number}' berhasil diperbarui.");
    }

    public function destroy(FinancialTransaction $transaction)
    {
        $oldValues = $transaction->toArray();

        if ($transaction->attachment && Storage::disk('public')->exists($transaction->attachment)) {
            Storage::disk('public')->delete($transaction->attachment);
        }

        $transaction->delete();

        $this->financialService->log('delete', 'FinancialTransaction', $transaction->id, $oldValues, null);

        return redirect()->route('admin.finance.transactions.index')
            ->with('success', "Transaksi '{$transaction->transaction_number}' berhasil dihapus.");
    }

    public function export(Request $request): StreamedResponse
    {
        $query = FinancialTransaction::with(['account', 'creator', 'tour']);

        if ($accountId = $request->input('account_id')) {
            $query->where('account_id', $accountId);
        }
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }
        if ($startDate = $request->input('start_date')) {
            $query->whereDate('transaction_date', '>=', $startDate);
        }
        if ($endDate = $request->input('end_date')) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }
        if ($tourId = $request->input('tour_id')) {
            $query->where('tour_id', $tourId);
        }
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="transactions-' . date('Y-m-d') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No Transaksi', 'Tanggal', 'Kode Akun', 'Nama Akun', 'Tipe', 'Nominal', 'Keterangan', 'Referensi', 'Kategori', 'Terkait Tour']);

            $query->orderBy('transaction_date', 'asc')->chunk(200, function ($transactions) use ($handle) {
                foreach ($transactions as $t) {
                    fputcsv($handle, [
                        $t->transaction_number,
                        $t->transaction_date->format('Y-m-d'),
                        $t->account?->code ?? '',
                        $t->account?->name ?? '',
                        strtoupper($t->type),
                        $t->amount,
                        $t->description_text,
                        $t->reference ?? '',
                        $t->category ?? '',
                        $t->tour?->title ?? '',
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);

        $imported = 0;
        $errors = [];

        while (($row = fgetcsv($handle)) !== false) {
            // Expected columns: date, account_code, type, amount, description, reference, category
            if (count($row) < 5) continue;

            $date = trim($row[0] ?? '');
            $code = trim($row[1] ?? '');
            $type = strtolower(trim($row[2] ?? ''));
            $amount = (float) trim($row[3] ?? 0);
            $desc = trim($row[4] ?? '');
            $ref = trim($row[5] ?? null);
            $cat = trim($row[6] ?? null);

            $account = FinancialAccount::where('code', $code)->first();
            if (!$account) {
                $errors[] = "Baris dengan kode akun '{$code}' tidak ditemukan.";
                continue;
            }

            if (!in_array($type, ['debit', 'credit']) || $amount <= 0 || empty($desc)) {
                $errors[] = "Baris transaksi '{$desc}' tidak valid.";
                continue;
            }

            try {
                $trx = FinancialTransaction::create([
                    'transaction_number' => $this->financialService->generateTransactionNumber(),
                    'account_id' => $account->id,
                    'transaction_date' => Carbon::parse($date)->toDateString(),
                    'type' => $type,
                    'amount' => $amount,
                    'description' => $desc,
                    'reference' => $ref,
                    'category' => $cat,
                    'created_by' => Auth::user()?->id,
                ]);
                $imported++;
            } catch (\Throwable $e) {
                $errors[] = "Gagal simpan baris: " . $e->getMessage();
            }
        }

        fclose($handle);

        $msg = "Berhasil mengimpor {$imported} transaksi.";
        if (count($errors) > 0) {
            $msg .= " Catatan: " . count($errors) . " baris diabaikan karena format tidak valid.";
        }

        return redirect()->route('admin.finance.transactions.index')->with('success', $msg);
    }
}
