<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_overview_summarizes_transactions_and_income_sources(): void
    {
        $this->actingAs(User::factory()->create());
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
        $ownerFunding = $this->category('Owner Funding', 'Money In');
        $milkSales = $this->category('Milk Sales', 'Sales');
        $feed = $this->category('Feed', 'Expense');

        $this->transaction($ownerFunding, 'Money In', '2026-06-03', 50);
        $this->transaction($milkSales, 'Sales', '2026-06-04', 100);
        $this->transaction($milkSales, 'Sales', '2026-05-04', 25);
        $this->transaction($feed, 'Expense', '2026-06-05', 20);

        $this->get(route('finance.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Finance/Index')
                ->where('section', 'overview')
                ->where('monthLabel', 'June 2026')
                ->where('overview.summary.totalIncome', 150)
                ->where('overview.summary.totalExpenses', 20)
                ->where('overview.summary.netProfit', 130)
                ->where('overview.summary.ownerFunding', 50)
                ->where('overview.summary.farmSales', 100)
                ->where('overview.expenses.0.category', 'Feed')
                ->where('overview.expenses.0.amount', 20)
                ->has('overview.incomeMonths', 6)
                ->where('overview.incomeSources.0.name', 'Milk Sales')
                ->where('overview.incomeSources.0.values.4.value', 25)
                ->where('overview.incomeSources.0.values.5.value', 100)
            );

        Carbon::setTestNow();
    }

    public function test_transactions_can_be_filtered_created_and_soft_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
        $sales = $this->category('Milk Sales', 'Sales');
        $feed = $this->category('Feed', 'Expense');
        $matching = $this->transaction($feed, 'Expense', '2026-06-05', 30);
        $this->transaction($sales, 'Sales', '2026-06-06', 90);

        $this->get(route('finance.index', [
            'section' => 'transactions',
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'category_id' => $feed->id,
        ]))->assertInertia(fn (Assert $page) => $page
            ->component('Finance/Index')
            ->where('section', 'transactions')
            ->where('transactions.total', 1)
            ->where('transactions.data.0.category', 'Feed')
            ->where('transactions.data.0.amount', 30)
        );

        $indexUrl = route('finance.index', ['section' => 'transactions']);
        $this->from($indexUrl)->post(route('transactions.store'), [
            'date' => '2026-06-15',
            'type' => 'Sales',
            'category_id' => $feed->id,
            'description' => 'Invalid category/type combination',
            'amount' => 12.5,
        ])->assertRedirect($indexUrl)->assertSessionHasErrors('category_id');

        $this->from($indexUrl)->post(route('transactions.store'), [
            'date' => '2026-06-15',
            'type' => 'Sales',
            'category_id' => $sales->id,
            'description' => 'Milk delivery',
            'units' => -1,
            'unit_cost' => 12.5,
            'amount' => 12.5,
        ])->assertRedirect($indexUrl);

        $created = Transaction::where('description', 'Milk delivery')->firstOrFail();
        $this->assertDatabaseHas('transactions', [
            'id' => $created->id,
            'category_name' => 'Milk Sales',
            'user_id' => auth()->id(),
            'amount' => 12.5,
        ]);

        $this->from($indexUrl)->delete(route('transactions.destroy', $matching))->assertRedirect($indexUrl);
        $this->assertSoftDeleted('transactions', ['id' => $matching->id]);

        Carbon::setTestNow();
    }

    public function test_finance_export_downloads_excel_compatible_csv_for_the_selected_range(): void
    {
        $this->actingAs(User::factory()->create());
        $sales = $this->category('Milk Sales', 'Sales');
        $this->transaction($this->category('Owner Funding', 'Money In'), 'Money In', '2026-05-20', 100);
        $this->transaction($this->category('Feed', 'Expense'), 'Expense', '2026-05-25', 25);
        $this->transaction($sales, 'Sales', '2026-06-07', 45, 'Milk delivery');

        $this->get(route('finance.export', [
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'category_id' => $sales->id,
        ]))
            ->assertDownload('farm-transactions-2026-06-01-to-2026-06-30.csv')
            ->assertStreamedContent(
                "﻿Date,Text,Description,Units,\"Unit Costs\",Amount,\"Running Balance\",\"P&L Category\"\n".
                ",\"Cash Brought Forward\",,,,,75.00,\n".
                "2026-06-07,\"Sales - Milk Sales\",\"Milk delivery\",,,-45.00,120.00,\"Milk Sales\"\n"
            );
    }

    public function test_finance_export_replays_signed_transactions_into_running_balance(): void
    {
        $this->actingAs(User::factory()->create());
        $this->transaction($this->category('Owner Funding', 'Money In'), 'Money In', '2026-05-31', 100);
        $sales = $this->category('Milk Sales', 'Sales');
        $funding = $this->category('Grant', 'Money In');
        $expense = $this->category('Feed', 'Expense');
        $this->transaction($sales, 'Sales', '2026-06-01', 45, 'Milk sale');
        $this->transaction($funding, 'Money In', '2026-06-02', 20, 'Grant received');
        $this->transaction($expense, 'Expense', '2026-06-03', 10, 'Feed purchase');

        $this->get(route('finance.export', [
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
        ]))->assertStreamedContent(
            "﻿Date,Text,Description,Units,\"Unit Costs\",Amount,\"Running Balance\",\"P&L Category\"\n".
                ",\"Cash Brought Forward\",,,,,100.00,\n".
                "2026-06-01,\"Sales - Milk Sales\",\"Milk sale\",,,-45.00,145.00,\"Milk Sales\"\n".
                "2026-06-02,\"Money In - Grant\",\"Grant received\",,,-20.00,165.00,Grant\n".
                "2026-06-03,\"Expense - Feed\",\"Feed purchase\",,,10.00,155.00,Feed\n"
        );
    }

    public function test_finance_export_treats_user_text_as_plain_spreadsheet_content(): void
    {
        $this->actingAs(User::factory()->create());
        $sales = $this->category('Milk Sales', 'Sales');
        $this->transaction($sales, 'Sales', '2026-06-07', 45, '=HYPERLINK("https://example.test","open")');

        $this->get(route('finance.export', [
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-30',
            'category_id' => $sales->id,
        ]))->assertStreamedContent(
            "﻿Date,Text,Description,Units,\"Unit Costs\",Amount,\"Running Balance\",\"P&L Category\"\n".
                ",\"Cash Brought Forward\",,,,,0.00,\n".
                "2026-06-07,\"Sales - Milk Sales\",\"'=HYPERLINK(\"\"https://example.test\"\",\"\"open\"\")\",,,-45.00,45.00,\"Milk Sales\"\n"
        );
    }

    private function category(string $name, string $type): Category
    {
        return Category::create([
            'name' => $name,
            'type' => $type,
            'pnl_category' => $name,
        ]);
    }

    private function transaction(Category $category, string $type, string $date, float $amount, ?string $description = null): Transaction
    {
        return Transaction::create([
            'date' => $date,
            'type' => $type,
            'category_id' => $category->id,
            'category_name' => $category->name,
            'description' => $description,
            'amount' => $amount,
        ]);
    }
}
