<?php

namespace App\Domain\MarketData;

class FinancialConcepts
{
    /**
     * Source tags in preference order. Each observation is retained; the statement
     * builder chooses a compatible reported tag without summing alternatives.
     *
     * @return array<string, array{label: string, kind: string, unit: string, tags: list<string>}>
     */
    public static function definitions(): array
    {
        return [
            'revenue' => ['label' => 'Revenue', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['RevenueFromContractWithCustomerExcludingAssessedTax', 'Revenues', 'SalesRevenueNet', 'RevenueFromContractWithCustomerIncludingAssessedTax']],
            'gross_profit' => ['label' => 'Gross profit', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['GrossProfit']],
            'operating_income' => ['label' => 'Operating income', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['OperatingIncomeLoss']],
            'net_income' => ['label' => 'Net income', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['NetIncomeLoss', 'ProfitLoss']],
            'interest_expense' => ['label' => 'Interest expense', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['InterestExpense', 'InterestExpenseDebt']],
            'interest_income' => ['label' => 'Interest income', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['InterestIncomeNonOperating', 'InterestIncome']],
            'income_tax' => ['label' => 'Income tax expense', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['IncomeTaxExpenseBenefit']],
            'income_before_tax' => ['label' => 'Income before tax', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['IncomeLossFromContinuingOperationsBeforeIncomeTaxesExtraordinaryItemsNoncontrollingInterest']],
            'cash' => ['label' => 'Cash and cash equivalents', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['CashAndCashEquivalentsAtCarryingValue']],
            'short_term_investments' => ['label' => 'Short-term investments', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['ShortTermInvestments', 'MarketableSecuritiesCurrent']],
            'receivables' => ['label' => 'Current accounts receivable', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['AccountsReceivableNetCurrent', 'AccountsNotesAndOtherReceivablesNetCurrent']],
            'assets' => ['label' => 'Total assets', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['Assets']],
            'current_assets' => ['label' => 'Current assets', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['AssetsCurrent']],
            'liabilities' => ['label' => 'Total liabilities', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['Liabilities']],
            'current_liabilities' => ['label' => 'Current liabilities', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['LiabilitiesCurrent']],
            'equity' => ['label' => 'Stockholders’ equity', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['StockholdersEquity']],
            'short_term_debt' => ['label' => 'Short-term borrowings', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['ShortTermBorrowings', 'ShortTermDebtCurrent']],
            'current_long_term_debt' => ['label' => 'Current portion of long-term debt', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['LongTermDebtCurrent']],
            'noncurrent_debt' => ['label' => 'Noncurrent long-term debt', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['LongTermDebtNoncurrent']],
            'reported_long_term_debt' => ['label' => 'Reported aggregate long-term debt', 'kind' => 'balance', 'unit' => 'USD', 'tags' => ['LongTermDebt']],
            'operating_cash_flow' => ['label' => 'Operating cash flow', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['NetCashProvidedByUsedInOperatingActivities']],
            'investing_cash_flow' => ['label' => 'Investing cash flow', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['NetCashProvidedByUsedInInvestingActivities']],
            'financing_cash_flow' => ['label' => 'Financing cash flow', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['NetCashProvidedByUsedInFinancingActivities']],
            'capex' => ['label' => 'Capital expenditure', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['PaymentsToAcquirePropertyPlantAndEquipment']],
            'depreciation_amortization' => ['label' => 'Depreciation and amortization', 'kind' => 'flow', 'unit' => 'USD', 'tags' => ['DepreciationDepletionAndAmortization']],
            'diluted_eps' => ['label' => 'Diluted earnings per share', 'kind' => 'flow', 'unit' => 'USD/shares', 'tags' => ['EarningsPerShareDiluted']],
            'diluted_shares' => ['label' => 'Weighted average diluted shares', 'kind' => 'flow', 'unit' => 'shares', 'tags' => ['WeightedAverageNumberOfDilutedSharesOutstanding']],
            'reported_shares' => ['label' => 'Reported common shares outstanding', 'kind' => 'balance', 'unit' => 'shares', 'tags' => ['CommonStockSharesOutstanding', 'EntityCommonStockSharesOutstanding']],
        ];
    }
}
