# Finance Module Design for IndoBaliTour

## Overview
The Finance module will be a **stand‑alone feature** under the existing Laravel admin panel. It provides the ability to:
- Define **financial accounts** (assets, liabilities, equity, revenue, expense).
- Record **transactions** (debits & credits) against those accounts.
- Generate **standard financial reports** (Trial Balance, Profit & Loss, Balance Sheet, Cash Flow) with date‑range filtering.
- Export reports as HTML (view‑only) and optionally PDF (future extension).

The design respects the current project structure:
- **Laravel 10+** (Eloquent, resource controllers, Blade layouts).
- Admin routes are protected by `auth` + `admin` middleware.
- Asset pipeline uses **Vite** → compiled to `public/build`.
- Existing styling and UI components (Bootstrap/Tailwind) will be reused.

> No code will be executed now; this document serves as a blueprint for developers.

---

## 1. Data Model
### ER Diagram (Mermaid)
```mermaid
classDiagram
    class FinancialAccount {
        +bigint id
        +string name
        +enum type {asset, liability, equity, revenue, expense}
        +decimal opening_balance
        +timestamp created_at
        +timestamp updated_at
    }
    class FinancialTransaction {
        +bigint id
        +bigint account_id
        +date transaction_date
        +string description
        +decimal debit
        +decimal credit
        +string reference
        +bigint created_by
        +timestamp created_at
        +timestamp updated_at
    }
    FinancialAccount "1" <-- "*" FinancialTransaction : has
```

### Tables & Fields
| Table | Columns | Description |
|-------|----------|-------------|
| **financial_accounts** | `id` (PK, AI) <br> `name` (string, unique) <br> `type` (enum) <br> `opening_balance` (decimal, default 0) <br> `created_at` <br> `updated_at` | Core chart of accounts. |
| **financial_transactions** | `id` (PK, AI) <br> `account_id` (FK → financial_accounts.id) <br> `transaction_date` (date) <br> `description` (string) <br> `debit` (decimal, nullable) <br> `credit` (decimal, nullable) <br> `reference` (string, nullable) <br> `created_by` (FK → users.id) <br> `created_at` <br> `updated_at` | Double‑entry ledger entries. Only one of `debit`/`credit` should be filled per row; validation enforces this. |
| **financial_report_caches** (optional) | `id` (PK) <br> `type` (string) <br> `parameters` (json) <br> `generated_at` (timestamp) <br> `report_data` (json) | Caches pre‑computed reports for heavy queries (future optimization). |

## 2. API / Routing Plan
All routes live inside the existing `admin` group in **routes/web.php**.
```php
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Accounts CRUD
    Route::resource('financial/accounts', App\Http\Controllers\Admin\FinancialAccountController::class);

    // Transactions CRUD (no separate edit view, reuse same form)
    Route::resource('financial/transactions', App\Http\Controllers\Admin\FinancialTransactionController::class);

    // Reporting endpoints – read‑only
    Route::get('financial/reports/{type}', [App\Http\Controllers\Admin\FinancialReportController::class, 'show'])
        ->where('type', 'trial-balance|profit-loss|balance-sheet|cash-flow')
        ->name('financial.reports.show');
});
```
**Route Naming Conventions**
- `admin.financial.accounts.*`
- `admin.financial.transactions.*`
- `admin.financial.reports.show`

## 3. Controllers & Services
### 3.1 FinancialAccountController (resource)
- `index()` – list accounts (paginated, filter by type).
- `create()` – show form.
- `store(Request $request)` – validate & create.
- `edit(FinancialAccount $account)` – edit form.
- `update(Request $request, FinancialAccount $account)` – validate & update.
- `destroy(FinancialAccount $account)` – soft‑delete (optional `deleted_at`).
    
### 3.2 FinancialTransactionController (resource)
- `index()` – list with date & account filters.
- `create()` – form with account dropdown, date picker, debit/credit toggle.
- `store(Request $request)` – validation (exactly one of debit/credit present, positive number).
- `edit()` / `update()` – similar to `store`.
- `destroy()` – remove entry.

### 3.3 FinancialReportController (single method)
```php
public function show(string $type, Request $request)
{
    // $type = trial-balance | profit-loss | balance-sheet | cash-flow
    // Accept query params: start_date, end_date, account_id (optional)
    $report = app(FinancialService::class)->generate($type, $request->all());
    return view('admin.finance.reports.' . $type, compact('report'));
}
```
### 3.4 FinancialService (app/Services/FinancialService.php)
Responsible for business logic:
- Compute **running balances** per account.
- Aggregate figures for each report type.
- Optionally cache results.
- Provide helper methods used by controllers and tests.

## 4. Blade Views (admin UI)
All views placed under `resources/views/admin/finance/`.
| View | Purpose |
|------|---------|
| `accounts/index.blade.php` | Table of accounts, actions (edit, delete). |
| `accounts/create.blade.php` & `accounts/edit.blade.php` | Form with fields: name, type (select), opening balance. |
| `transactions/index.blade.php` | Transaction list with filters (date range, account). |
| `transactions/create.blade.php` & `transactions/edit.blade.php` | Form: date picker, account selector, description, debit, credit, reference. |
| `reports/trial-balance.blade.php` | Two‑column table (debit / credit) plus totals. |
| `reports/profit-loss.blade.php` | Income‑statement style layout with revenue, expenses, net profit. |
| `reports/balance-sheet.blade.php` | Assets vs Liabilities & Equity. |
| `reports/cash-flow.blade.php` | Operating / Investing / Financing cash flows. |

All pages extend the existing admin layout:
```blade
@extends('layouts.admin')
@section('content')
    {{-- page specific markup --}}
@endsection
```
Common UI components (pagination, alerts, modals) will reuse the project's partials.

## 5. Permissions & Validation
- **Middleware**: `admin` already restricts to users with `role = admin` (or `superadmin`). No extra middleware needed.
- **Form Request Validation** (e.g., `StoreFinancialTransactionRequest`):
  ```php
  public function rules()
  {
      return [
          'account_id' => 'required|exists:financial_accounts,id',
          'transaction_date' => 'required|date',
          'description' => 'required|string|max:255',
          'debit' => 'nullable|numeric|min:0',
          'credit' => 'nullable|numeric|min:0',
          'reference' => 'nullable|string|max:100',
          // Ensure exactly one of debit/credit is present
          'debit' => Rule::requiredIf(fn() => $this->input('credit') === null),
          'credit' => Rule::requiredIf(fn() => $this->input('debit') === null),
      ];
  }
  ```
- **Model Rules**: `FinancialTransaction` casts `debit`/`credit` to `decimal:2`.

## 6. Reporting Logic (High‑Level)
### 6.1 Trial Balance
1. For each account, compute **balance = opening_balance + Σ(debits) - Σ(credits)**.
2. Split into debit column (if balance > 0) and credit column (if balance < 0).
3. Totals must match.

### 6.2 Profit & Loss (Income Statement)
- Revenue accounts → sum of **credits**.
- Expense accounts → sum of **debits**.
- Net Profit = Revenue - Expenses.

### 6.3 Balance Sheet
- Assets (debit balances) vs Liabilities + Equity (credit balances).
- Must balance (Assets = Liabilities + Equity).

### 6.4 Cash Flow (Simplified)
- Use transaction `reference` or a dedicated **cash flow type** field (future extension). For now, provide a **cash‑account** (type = asset) and compute net cash movement.

All calculations are performed in **FinancialService** using Eloquent queries with appropriate `whereDate` filters.

## 7. Migration Sketches
Below are the PHP migration stubs (to be placed in `database/migrations`). They are **not executed** now.
```php
// 2026_11_09_000001_create_financial_accounts_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->enum('type', ['asset','liability','equity','revenue','expense']);
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->timestamps();
        });
    }
    public function down()
    {
        Schema::dropIfExists('financial_accounts');
    }
};
```
```php
// 2026_11_09_000002_create_financial_transactions_table.php
return new class extends Migration {
    public function up()
    {
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('financial_accounts')->onDelete('cascade');
            $table->date('transaction_date');
            $table->string('description');
            $table->decimal('debit', 15, 2)->nullable();
            $table->decimal('credit', 15, 2)->nullable();
            $table->string('reference')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }
    public function down()
    {
        Schema::dropIfExists('financial_transactions');
    }
};
```
*(Optionally a cache table migration can be added later.)*

## 8. Integration Steps for Developers
1. **Add migrations** (copy the stubs above). Run `php artisan migrate`.
2. **Create models** `FinancialAccount.php` and `FinancialTransaction.php` with relationships.
3. **Generate controllers** using `php artisan make:controller Admin/FinancialAccountController --resource` etc., then fill with the method outlines.
4. **Create Service** `app/Services/FinancialService.php`.
5. **Add Blade files** under `resources/views/admin/finance/` following the view list.
6. **Register routes** (append to `routes/web.php` inside the admin group).
7. **Menu integration** – edit `resources/views/layouts/admin.blade.php` to add a sidebar entry:
   ```blade
   <li class="nav-item">
       <a class="nav-link" href="{{ route('admin.financial.accounts.index') }}">
           <i class="fas fa-wallet"></i> Finance
       </a>
   </li>
   ```
8. **Write tests** – unit tests for `FinancialService` and feature tests for CRUD routes.
9. **Update documentation** – add a section in `PANDUAN_PENGGUNAAN.md` describing how admins use the Finance module.

## 9. Future Enhancements (Roadmap)
- **Multi‑currency support** (exchange rates, base currency).
- **Import/Export** (CSV, OFX) for bulk transaction uploads.
- **PDF report generation** (using `barryvdh/laravel-dompdf`).
- **Audit trail** (log every change with before/after values).
- **Role‑based permissions** (view‑only, accountant, finance‑admin).
- **Integration with external accounting SaaS** via APIs.

---

*Prepared by Antigravity – a powerful agentic coding assistant.*
11