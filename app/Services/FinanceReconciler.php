<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class FinanceReconciler
{
    /**
     * Rebuild all virtual balances from the user's ledger, month by month.
     * Operational outflows are netted against the same month's inflows;
     * any uncovered amount becomes an operating deficit carried forward.
     */
    public function calculate(User $user): array
    {
        $transactions = $user->transactions()->with('category')->orderBy('transaction_date')->orderBy('id')->get();
        $periods = [];
        $wallet = 0;
        $operationalDeficit = 0;
        $actualCash = 0;

        foreach ($transactions->groupBy(fn ($transaction) => $transaction->transaction_date->format('Y-m')) as $key => $items) {
            $inflows = $items->where('type', 'income');
            $operational = $items->where('type', 'operational_expense')->sum('amount');
            $personal = $items->where('type', 'personal_expense')->sum('amount');
            $income = $inflows->sum('amount');
            $walletStart = $wallet;
            $deficitStart = $operationalDeficit;

            $netInflow = max(0, $income - $operational - $operationalDeficit);
            $operationalDeficit = max(0, $operationalDeficit + $operational - $income);
            $weightedPercent = $income > 0
                ? $inflows->sum(fn ($transaction) => $transaction->amount * ($transaction->spending_percentage_snapshot ?? 20)) / $income
                : 0;
            $allocation = (int) floor($netInflow * $weightedPercent / 100);
            $wallet = $walletStart + $allocation - $personal;
            $actualCash += $income - $operational - $personal;

            $periods[$key] = [
                'key' => $key,
                'inflow' => (int) $income,
                'operational_expense' => (int) $operational,
                'personal_expense' => (int) $personal,
                'net_inflow' => (int) $netInflow,
                'spending_percentage' => round($weightedPercent, 2),
                'spending_allocation' => $allocation,
                'wallet_start' => (int) $walletStart,
                'wallet_rollover' => max(0, $walletStart),
                'spending_deficit_start' => max(0, -$walletStart),
                'spending_wallet' => (int) $wallet,
                'spending_deficit' => max(0, -$wallet),
                'protected_funds' => (int) ($actualCash - $wallet),
                'actual_cash' => (int) $actualCash,
                'operational_deficit_start' => (int) $deficitStart,
                'operational_deficit' => (int) $operationalDeficit,
                'transactions' => $items,
            ];
        }

        return [
            'periods' => collect($periods),
            'spending_wallet' => (int) $wallet,
            'spending_deficit' => max(0, -$wallet),
            'operational_deficit' => (int) $operationalDeficit,
            'actual_cash_from_ledger' => (int) $actualCash,
            'actual_cash' => (int) ($actualCash + ($user->cash_adjustment ?? 0)),
            'cash_adjustment' => (int) ($user->cash_adjustment ?? 0),
            'protected_funds' => (int) ($actualCash - $wallet),
            'transactions' => $transactions,
        ];
    }

    public function period(array $ledger, int $year, int $month): array
    {
        $key = sprintf('%04d-%02d', $year, $month);
        return $ledger['periods']->get($key, [
            'key' => $key, 'inflow' => 0, 'operational_expense' => 0, 'personal_expense' => 0,
            'net_inflow' => 0, 'spending_percentage' => 0, 'spending_allocation' => 0,
            'wallet_start' => 0, 'wallet_rollover' => 0, 'spending_deficit_start' => 0,
            'spending_wallet' => 0, 'spending_deficit' => 0, 'protected_funds' => 0,
            'actual_cash' => 0, 'operational_deficit_start' => 0, 'operational_deficit' => 0,
            'transactions' => new Collection(),
        ]);
    }
}
