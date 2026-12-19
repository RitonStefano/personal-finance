<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Transaction;
use App\Services\FinanceReconciler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    private function month(): int { return (int) request('month', now()->month); }
    private function year(): int { return (int) request('year', now()->year); }
    private function periodTransactions(int $month, int $year)
    {
        return Transaction::with('category')->where('user_id', auth()->id())->whereMonth('transaction_date', $month)->whereYear('transaction_date', $year);
    }
    private function reconciler(): FinanceReconciler { return app(FinanceReconciler::class); }

    public function dashboard()
    {
        $ledger = $this->reconciler()->calculate(auth()->user());
        $period = $this->reconciler()->period($ledger, $this->year(), $this->month());
        $transactions = $this->periodTransactions($this->month(), $this->year())->latest('transaction_date')->take(6)->get();
        $month = $this->month(); $year = $this->year();
        $chart = collect(range(5, 0))->map(function ($offset) use ($ledger) {
            $date = now()->setDate($this->year(), $this->month(), 1)->subMonths($offset);
            $monthly = $this->reconciler()->period($ledger, $date->year, $date->month);
            return ['label' => $date->translatedFormat('M'), 'income' => $monthly['inflow'], 'expense' => $monthly['operational_expense'] + $monthly['personal_expense']];
        });
        return view('finance.dashboard', compact('ledger', 'period', 'transactions', 'chart', 'month', 'year'));
    }

    public function transactions(Request $request)
    {
        $query = Transaction::with('category')->where('user_id', auth()->id());
        if ($request->filled('month')) $query->whereMonth('transaction_date', $request->integer('month'));
        if ($request->filled('year')) $query->whereYear('transaction_date', $request->integer('year'));
        if (in_array($request->input('type'), ['income', 'operational_expense', 'personal_expense'], true)) $query->where('type', $request->input('type'));
        if ($request->filled('search')) $query->where('description', 'like', '%'.$request->string('search').'%');
        $transactions = $query->orderByDesc('transaction_date')->paginate(12)->withQueryString();
        return view('finance.transactions', compact('transactions'));
    }

    public function createTransaction()
    {
        $transaction = new Transaction(['transaction_date' => today(), 'type' => request('type', 'personal_expense')]);
        return view('finance.transaction-form', ['transaction' => $transaction, 'categories' => $this->userCategories()]);
    }
    public function editTransaction(Transaction $transaction) { $this->authorizeTransaction($transaction); return view('finance.transaction-form', ['transaction' => $transaction, 'categories' => $this->userCategories()]); }
    private function userCategories() { return Category::where('user_id', auth()->id())->orderBy('name')->get(); }
    private function authorizeTransaction(Transaction $transaction): void { abort_unless($transaction->user_id === auth()->id(), 404); }

    private function transactionData(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(['income', 'operational_expense', 'personal_expense'])],
            'description' => ['required', 'string', 'max:160'], 'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'transaction_date' => ['required', 'date'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', auth()->id())->where('type', $request->input('type'))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }
    public function storeTransaction(Request $request)
    {
        $data = $this->transactionData($request);
        if ($data['type'] === 'income') $data['spending_percentage_snapshot'] = auth()->user()->spending_percentage ?? 20;
        DB::transaction(fn () => auth()->user()->transactions()->create($data));
        return redirect()->route('transactions.index')->with('success', 'Transaksi tersimpan. Saldo dan alokasi dihitung ulang dari ledger.');
    }
    public function updateTransaction(Request $request, Transaction $transaction)
    {
        $this->authorizeTransaction($transaction);
        $data = $this->transactionData($request);
        if ($data['type'] === 'income') {
            $data['spending_percentage_snapshot'] = $transaction->type === 'income'
                ? ($transaction->spending_percentage_snapshot ?? 20)
                : (auth()->user()->spending_percentage ?? 20);
        } else {
            $data['spending_percentage_snapshot'] = null;
        }
        DB::transaction(fn () => $transaction->update($data));
        return redirect()->route('transactions.index')->with('success', 'Transaksi diperbarui dan ledger direkonsiliasi ulang.');
    }
    public function deleteTransaction(Transaction $transaction)
    {
        $this->authorizeTransaction($transaction);
        DB::transaction(fn () => $transaction->delete());
        return back()->with('success', 'Transaksi dihapus dan ledger direkonsiliasi ulang.');
    }

    public function categories() { $categories = Category::withCount('transactions')->where('user_id', auth()->id())->orderBy('name')->get()->groupBy('type'); return view('finance.categories', compact('categories')); }
    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->where('user_id', auth()->id())->where('type', $request->input('type'))],
            'type' => ['required', Rule::in(['income', 'operational_expense', 'personal_expense'])], 'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        auth()->user()->categories()->create($data);
        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }
    public function updateCategory(Request $request, Category $category)
    {
        $this->authorizeCategory($category);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')->where('user_id', auth()->id())->where('type', $request->input('type'))->ignore($category->id)],
            'type' => ['required', Rule::in(['income', 'operational_expense', 'personal_expense'])], 'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);
        if ($category->transactions()->exists() && $category->type !== $data['type']) return back()->withErrors(['type' => 'Jenis kategori tidak dapat diubah karena kategori masih digunakan transaksi.']);
        $category->update($data);
        return back()->with('success', 'Kategori diperbarui.');
    }
    private function authorizeCategory(Category $category): void { abort_unless($category->user_id === auth()->id(), 404); }
    public function deleteCategory(Category $category)
    {
        $this->authorizeCategory($category);
        if ($category->transactions()->exists()) return back()->withErrors(['category' => 'Kategori masih dipakai transaksi. Pindahkan transaksi ke kategori lain sebelum menghapusnya.']);
        $category->delete();
        return back()->with('success', 'Kategori dihapus.');
    }

    public function wallet()
    {
        $ledger = $this->reconciler()->calculate(auth()->user());
        return view('finance.wallet', compact('ledger'));
    }
    public function protectedFunds()
    {
        $ledger = $this->reconciler()->calculate(auth()->user());
        return view('finance.protected-funds', compact('ledger'));
    }
    public function settings()
    {
        $ledger = $this->reconciler()->calculate(auth()->user());
        return view('finance.settings', compact('ledger'));
    }
    public function updateSettings(Request $request)
    {
        $data = $request->validate(['spending_percentage' => ['required', 'numeric', 'between:0,100', 'decimal:0,2']]);
        auth()->user()->update($data);
        return back()->with('success', 'Persentase tersimpan. Nilai baru hanya berlaku untuk inflow berikutnya.');
    }
    public function updateCashBalance(Request $request)
    {
        $data = $request->validate(['actual_cash_balance' => ['required', 'integer', 'between:-999999999999,999999999999']]);
        $ledger = $this->reconciler()->calculate(auth()->user());
        auth()->user()->update(['cash_adjustment' => $data['actual_cash_balance'] - $ledger['actual_cash_from_ledger']]);
        return back()->with('success', 'Actual Cash Balance diperbarui. Saldo virtual dan transaksi tidak berubah.');
    }

    public function reports()
    {
        $ledger = $this->reconciler()->calculate(auth()->user());
        $period = $this->reconciler()->period($ledger, $this->year(), $this->month());
        $transactions = $this->periodTransactions($this->month(), $this->year())->with('category')->get();
        $byCategory = $transactions->where('type', '!=', 'income')->groupBy('category_id')->map(fn ($items) => [
            'name' => $items->first()->category?->name ?? 'Tanpa kategori', 'color' => $items->first()->category?->color ?? '#94a3b8', 'total' => $items->sum('amount'),
        ])->sortByDesc('total');
        $months = collect(range(1, 12))->mapWithKeys(fn ($month) => [$month => now()->setMonth($month)->translatedFormat('F')]);
        $month = $this->month(); $year = $this->year();
        return view('finance.reports', compact('ledger', 'period', 'byCategory', 'months', 'month', 'year'));
    }
    public function export()
    {
        $rows = $this->periodTransactions($this->month(), $this->year())->with('category')->orderBy('transaction_date')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Jenis transaksi', 'Deskripsi', 'Kategori', 'Nominal (Rp)', 'Catatan']);
            $labels = ['income' => 'Inflow', 'operational_expense' => 'Biaya operasional', 'personal_expense' => 'Personal expense'];
            $safeCell = static fn (?string $value) => $value !== null && preg_match('/^[\s]*[=+@-]/u', $value) ? "'".$value : $value;
            foreach ($rows as $row) fputcsv($out, [$row->transaction_date->format('Y-m-d'), $labels[$row->type], $safeCell($row->description), $safeCell($row->category?->name ?? '-'), $row->amount, $safeCell($row->notes)]);
            fclose($out);
        }, 'laporan-'.$this->year().'-'.str_pad($this->month(), 2, '0', STR_PAD_LEFT).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
