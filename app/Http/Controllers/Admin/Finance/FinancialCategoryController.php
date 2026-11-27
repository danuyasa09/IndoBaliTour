<?php

namespace App\Http\Controllers\Admin\Finance;

use App\Http\Controllers\Controller;
use App\Models\FinancialCategory;
use App\Models\FinancialTransaction;
use Illuminate\Http\Request;

class FinancialCategoryController extends Controller
{
    /**
     * Display categories list with transaction totals
     */
    public function index(Request $request)
    {
        $cashbookSummary = \App\Services\FinanceSummary::all();
        $query = FinancialCategory::query();

        $typeFilter = $request->input('type');
        if ($typeFilter === 'debit') {
            $query->where('type', 'debit');
        } elseif ($typeFilter === 'credit') {
            $query->where('type', 'credit');
        }

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->orderBy('type', 'asc')->orderBy('name', 'asc')->get();

        // Calculate stats
        $totalCategories = FinancialCategory::count();
        $incomeCategoriesCount = FinancialCategory::where('type', 'debit')->count();
        $expenseCategoriesCount = FinancialCategory::where('type', 'credit')->count();

        return view('admin.finance.categories.index', compact(
            'cashbookSummary',
            'categories',
            'totalCategories',
            'incomeCategoriesCount',
            'expenseCategoriesCount'
        ));
    }

    /**
     * Store a new category
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:debit,credit,masuk,keluar',
        ]);

        $type = in_array($validated['type'], ['debit', 'masuk']) ? 'debit' : 'credit';
        $name = trim($validated['name']);

        // Check if exists
        $exists = FinancialCategory::where('type', $type)->where('name', $name)->exists();
        if ($exists) {
            return back()->withInput()->withErrors(['name' => "Jenis transaksi '{$name}' sudah ada untuk tipe ini."]);
        }

        FinancialCategory::create([
            'name' => $name,
            'type' => $type,
        ]);

        $label = $type === 'debit' ? 'Uang Masuk' : 'Uang Keluar';

        return redirect()->route('admin.finance.categories.index')
            ->with('success', "Jenis transaksi '{$name}' ({$label}) berhasil ditambahkan!");
    }

    /**
     * Update an existing category
     */
    public function update(Request $request, FinancialCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:debit,credit,masuk,keluar',
        ]);

        $type = in_array($validated['type'], ['debit', 'masuk']) ? 'debit' : 'credit';
        $oldName = $category->name;
        $newName = trim($validated['name']);

        // If name changed, check uniqueness
        if ($oldName !== $newName || $category->type !== $type) {
            $exists = FinancialCategory::where('type', $type)
                ->where('name', $newName)
                ->where('id', '!=', $category->id)
                ->exists();
            if ($exists) {
                return back()->withInput()->withErrors(['name' => "Jenis transaksi '{$newName}' sudah terdaftar."]);
            }
        }

        $category->update([
            'name' => $newName,
            'type' => $type,
        ]);

        // Keep existing transaction category strings synchronized
        if ($oldName !== $newName) {
            FinancialTransaction::where('category', $oldName)->update(['category' => $newName]);
        }

        return redirect()->route('admin.finance.categories.index')
            ->with('success', "Jenis transaksi '{$newName}' berhasil diperbarui.");
    }

    /**
     * Delete a category
     */
    public function destroy(FinancialCategory $category)
    {
        $transactionCount = FinancialTransaction::where('category', $category->name)->count();

        $name = $category->name;
        $category->delete();

        $msg = "Jenis transaksi '{$name}' berhasil dihapus.";
        if ($transactionCount > 0) {
            $msg .= " Catatan: {$transactionCount} transaksi terdahulu tetap tersimpan dengan label ini.";
        }

        return redirect()->route('admin.finance.categories.index')->with('success', $msg);
    }
}
