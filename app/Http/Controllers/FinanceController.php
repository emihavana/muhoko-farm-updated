<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $sixMonthStart = $monthStart->copy()->subMonths(5);
        $section = $request->string('section')->toString();
        $section = in_array($section, ['overview', 'transactions'], true) ? $section : 'overview';
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $startDate = $filters['start_date'] ?? $monthStart->toDateString();
        $endDate = $filters['end_date'] ?? $monthEnd->toDateString();
        $categoryId = $filters['category_id'] ?? null;

        $transactions = Transaction::query()
            ->whereBetween('date', [$startDate, $endDate])
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Transaction $transaction) => [
                'id' => $transaction->id,
                'date' => $transaction->date->toDateString(),
                'type' => $transaction->type,
                'category' => $transaction->category_name,
                'description' => $transaction->description,
                'units' => $transaction->units === null ? null : (float) $transaction->units,
                'unitCost' => $transaction->unit_cost === null ? null : (float) $transaction->unit_cost,
                'amount' => (float) $transaction->amount,
            ]);

        $currentMonthTransactions = Transaction::query()
            ->whereBetween('date', [$monthStart->toDateString(), $today->toDateString()])
            ->get(['type', 'category_name', 'amount'])
            ->groupBy('type');
        $sales = (float) $currentMonthTransactions->get('Sales', collect())->sum(fn (Transaction $transaction) => (float) $transaction->amount);
        $moneyIn = (float) $currentMonthTransactions->get('Money In', collect())->sum(fn (Transaction $transaction) => (float) $transaction->amount);
        $expenses = (float) $currentMonthTransactions->get('Expense', collect())->sum(fn (Transaction $transaction) => (float) $transaction->amount);
        $ownerFunding = (float) $currentMonthTransactions
            ->get('Money In', collect())
            ->filter(fn (Transaction $transaction) => str_contains(strtolower($transaction->category_name), 'owner funding'))
            ->sum(fn (Transaction $transaction) => (float) $transaction->amount);

        // Running balance uses the same rule as the CSV export:
        // expenses subtract, everything else adds, over all history.
        $balanceSql = "COALESCE(SUM(CASE WHEN type = 'Expense' THEN -amount ELSE amount END), 0)";

        $runningBalance = (float) Transaction::query()
            ->where('date', '<=', $today->toDateString())
            ->selectRaw("{$balanceSql} as balance")
            ->value('balance');

        $broughtForward = (float) Transaction::query()
            ->where('date', '<', $monthStart->toDateString())
            ->selectRaw("{$balanceSql} as balance")
            ->value('balance');

        $expenseBreakdown = Transaction::query()
            ->where('type', 'Expense')
            ->whereBetween('date', [$monthStart->toDateString(), $today->toDateString()])
            ->select('category_name')
            ->selectRaw('SUM(amount) as total')
            ->groupBy('category_name')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category_name,
                'amount' => round((float) $row->total, 2),
            ]);

        $months = [];
        for ($month = $sixMonthStart->copy(); $month->lte($today); $month->addMonth()) {
            $months[] = [
                'key' => $month->format('Y-m'),
                'label' => $month->format('M Y'),
            ];
        }

        $incomeBySource = [];
        $sourceTotals = [];
        foreach (Transaction::query()
            ->whereIn('type', ['Money In', 'Sales'])
            ->whereBetween('date', [$sixMonthStart->toDateString(), $today->toDateString()])
            ->get(['date', 'category_name', 'amount']) as $transaction) {
            $source = trim($transaction->category_name) ?: 'Uncategorized';
            $monthKey = $transaction->date->format('Y-m');
            $incomeBySource[$source][$monthKey] = ($incomeBySource[$source][$monthKey] ?? 0) + (float) $transaction->amount;
            $sourceTotals[$source] = ($sourceTotals[$source] ?? 0) + (float) $transaction->amount;
        }

        $colors = ['#22c55e', '#f59e0b', '#3b82f6', '#ec4899', '#6366f1'];
        $topSources = collect($sourceTotals)->sortDesc()->take(5)->keys();
        $incomeSources = $topSources->values()->map(fn (string $source, int $index) => [
            'name' => $source,
            'color' => $colors[$index % count($colors)],
            'values' => collect($months)->map(fn (array $month) => [
                'label' => $month['label'],
                'value' => round((float) ($incomeBySource[$source][$month['key']] ?? 0), 2),
            ])->all(),
        ]);

        return Inertia::render('Finance/Index', [
            'section' => $section,
            'asOf' => $today->format('F j, Y'),
            'monthLabel' => $today->format('F Y'),
            'today' => $today->toDateString(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'type']),
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'category_id' => $categoryId,
            ],
            'transactions' => $transactions,
            'overview' => [
                'summary' => [
                    'totalIncome' => round($sales + $moneyIn, 2),
                    'totalExpenses' => round($expenses, 2),
                    'runningBalance' => round($runningBalance, 2),
                    'broughtForward' => round($broughtForward, 2),
                    'ownerFunding' => round($ownerFunding, 2),
                    'farmSales' => round($sales, 2),
                ],
                'expenses' => $expenseBreakdown,
                'incomeMonths' => array_column($months, 'label'),
                'incomeSources' => $incomeSources,
            ],
        ]);
    }

    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $category = Category::findOrFail($data['category_id']);

        Transaction::create([
            'date' => $data['date'],
            'type' => $data['type'],
            'category_id' => $category->id,
            'category_name' => $category->name,
            'description' => $data['description'] ?? null,
            'units' => $data['units'] ?? null,
            'unit_cost' => $data['unit_cost'] ?? null,
            'amount' => $data['amount'],
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Transaction added.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return back()->with('success', 'Transaction deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $startDate = $filters['start_date'] ?? $monthStart->toDateString();
        $endDate = $filters['end_date'] ?? $today->copy()->endOfMonth()->toDateString();
        $categoryId = $filters['category_id'] ?? null;
        $transactions = Transaction::query()
            ->where('date', '<=', $endDate)
            ->with('category:id,pnl_category')
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'date', 'type', 'category_id', 'category_name', 'description', 'units', 'unit_cost', 'amount']);
        $balanceInCents = 0;
        $openingBalanceInCents = 0;
        $reportRows = [];

        foreach ($transactions as $transaction) {
            $date = $transaction->date->toDateString();
            $amountInCents = (int) round((float) $transaction->amount * 100);
            $signedAmountInCents = $transaction->type === 'Expense' ? $amountInCents : -$amountInCents;
            $balanceInCents -= $signedAmountInCents;

            if ($date < $startDate) {
                $openingBalanceInCents = $balanceInCents;
                continue;
            }

            if ($categoryId !== null && (int) $transaction->category_id !== (int) $categoryId) {
                continue;
            }

            $reportRows[] = [
                $date,
                $this->spreadsheetSafe($transaction->type.' - '.$transaction->category_name),
                $this->spreadsheetSafe($transaction->description),
                $transaction->units,
                $transaction->unit_cost,
                number_format($signedAmountInCents / 100, 2, '.', ''),
                number_format($balanceInCents / 100, 2, '.', ''),
                $this->spreadsheetSafe($transaction->category?->pnl_category),
            ];
        }

        $filename = "farm-transactions-{$startDate}-to-{$endDate}.csv";

        return response()->streamDownload(function () use ($openingBalanceInCents, $reportRows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Date', 'Text', 'Description', 'Units', 'Unit Costs', 'Amount', 'Running Balance', 'P&L Category']);
            fputcsv($output, [
                '',
                'Cash Brought Forward',
                '',
                '',
                '',
                '',
                number_format($openingBalanceInCents / 100, 2, '.', ''),
                '',
            ]);

            foreach ($reportRows as $row) {
                fputcsv($output, $row);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function spreadsheetSafe(?string $value): ?string
    {
        return $value !== null && preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}