<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Notifications\ResetPassword;
use Tests\TestCase;

class FinanceFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_login_page_is_available(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Masuk');
    }

    public function test_registration_creates_default_categories_and_authenticates_user(): void
    {
        $this->post('/register', [
            'name' => 'Finance Tester',
            'email' => 'finance-tester@example.test',
            'password' => 'FinanceTest123!',
            'password_confirmation' => 'FinanceTest123!',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'finance-tester@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('categories', 8);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'FinanceTest123!'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_link_can_be_requested_and_password_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset-user@example.test']);

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Buat kata sandi baru.');

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $user = User::factory()->create();

        $this->from('/reset-password/invalid')
            ->post('/reset-password', [
                'token' => 'invalid',
                'email' => $user->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])->assertRedirect('/reset-password/invalid')
            ->assertSessionHasErrors('email');
    }

    public function test_all_transaction_types_reconcile_cash_and_virtual_wallets(): void
    {
        $user = User::factory()->create();
        $categories = $this->categoriesFor($user);

        $this->actingAs($user);
        $this->record('income', 'Salary', 100000, $categories['income']);
        $this->record('operational_expense', 'Work transport', 10000, $categories['operational_expense']);
        $this->record('personal_expense', 'Lunch', 5000, $categories['personal_expense']);

        $ledger = app(FinanceReconciler::class)->calculate($user->fresh());
        $this->assertSame(85000, $ledger['actual_cash_from_ledger']);
        $this->assertSame(13000, $ledger['spending_wallet']);
        $this->assertSame(72000, $ledger['protected_funds']);
        $this->assertSame(0, $ledger['operational_deficit']);
    }

    public function test_cash_balance_adjustment_does_not_change_virtual_balances(): void
    {
        $user = User::factory()->create();
        $categories = $this->categoriesFor($user);

        $this->actingAs($user);
        $this->record('income', 'Salary', 100000, $categories['income']);
        $this->record('operational_expense', 'Work transport', 10000, $categories['operational_expense']);
        $this->record('personal_expense', 'Lunch', 5000, $categories['personal_expense']);
        $before = app(FinanceReconciler::class)->calculate($user->fresh());

        $this->put('/pengaturan/saldo-kas', ['actual_cash_balance' => 150000])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $after = app(FinanceReconciler::class)->calculate($user->fresh());
        $this->assertSame(150000, $after['actual_cash']);
        $this->assertSame(65000, $after['cash_adjustment']);
        $this->assertSame($before['spending_wallet'], $after['spending_wallet']);
        $this->assertSame($before['protected_funds'], $after['protected_funds']);
        $this->assertSame($before['operational_deficit'], $after['operational_deficit']);
        $this->assertSame($before['actual_cash_from_ledger'], $after['actual_cash_from_ledger']);
    }

    public function test_spending_percentage_is_snapshotted_per_income(): void
    {
        $user = User::factory()->create();
        $income = $this->categoriesFor($user)['income'];

        $this->actingAs($user);
        $first = $this->record('income', 'First salary', 100000, $income);
        $this->put('/pengaturan', ['spending_percentage' => 50])->assertSessionHasNoErrors();
        $second = $this->record('income', 'Second salary', 100000, $income);

        $this->assertSame(20.0, (float) $first->fresh()->spending_percentage_snapshot);
        $this->assertSame(50.0, (float) $second->fresh()->spending_percentage_snapshot);
        $this->put('/pengaturan', ['spending_percentage' => 100.01])->assertSessionHasErrors('spending_percentage');
    }

    public function test_transaction_validates_category_type_and_user_ownership(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $income = $this->categoriesFor($otherUser)['income'];

        $this->actingAs($user)
            ->post('/transaksi', [
                'type' => 'personal_expense',
                'description' => 'Invalid category',
                'amount' => 1000,
                'transaction_date' => now()->toDateString(),
                'category_id' => $income->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->post('/transaksi', [
            'type' => 'personal_expense',
            'description' => 'Zero amount',
            'amount' => 0,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $transaction = $otherUser->transactions()->create([
            'type' => 'income',
            'description' => 'Private transaction',
            'amount' => 1000,
            'transaction_date' => now()->toDateString(),
            'category_id' => $income->id,
            'spending_percentage_snapshot' => 20,
        ]);

        $this->get(route('transactions.edit', $transaction))->assertNotFound();
        $this->put(route('transactions.update', $transaction), [])->assertNotFound();
        $this->delete(route('transactions.destroy', $transaction))->assertNotFound();
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id]);
    }

    public function test_owned_transaction_can_be_updated_and_deleted_with_ledger_reconciliation(): void
    {
        $user = User::factory()->create();
        $personal = $this->categoriesFor($user)['personal_expense'];
        $this->actingAs($user);

        $transaction = $this->record('personal_expense', 'Lunch', 5000, $personal);
        $this->put(route('transactions.update', $transaction), [
            'type' => 'personal_expense',
            'description' => 'Updated lunch',
            'amount' => 3000,
            'transaction_date' => now()->toDateString(),
            'category_id' => $personal->id,
        ])->assertRedirect(route('transactions.index'))->assertSessionHasNoErrors();

        $ledger = app(FinanceReconciler::class)->calculate($user->fresh());
        $this->assertSame(-3000, $ledger['actual_cash_from_ledger']);
        $this->assertSame(-3000, $ledger['spending_wallet']);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'description' => 'Updated lunch', 'amount' => 3000]);

        $this->delete(route('transactions.destroy', $transaction))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
        $this->assertSame(0, app(FinanceReconciler::class)->calculate($user->fresh())['actual_cash_from_ledger']);
    }

    public function test_categories_can_be_created_renamed_and_deleted_when_unused(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/kategori', ['name' => 'Travel', 'type' => 'personal_expense', 'color' => '#34785a'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $category = $user->categories()->where('name', 'Travel')->firstOrFail();

        $this->put(route('categories.update', $category), [
            'name' => 'Holiday',
            'type' => 'personal_expense',
            'color' => '#5689ab',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Holiday', 'color' => '#5689ab']);

        $this->delete(route('categories.destroy', $category))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_operational_deficit_carries_forward_until_covered_by_new_income(): void
    {
        $user = User::factory()->create();
        $categories = $this->categoriesFor($user);
        $user->transactions()->createMany([
            ['type' => 'income', 'description' => 'October income', 'amount' => 100000, 'transaction_date' => '2026-10-01', 'category_id' => $categories['income']->id, 'spending_percentage_snapshot' => 20],
            ['type' => 'operational_expense', 'description' => 'October costs', 'amount' => 120000, 'transaction_date' => '2026-10-02', 'category_id' => $categories['operational_expense']->id],
            ['type' => 'income', 'description' => 'November income', 'amount' => 50000, 'transaction_date' => '2026-11-01', 'category_id' => $categories['income']->id, 'spending_percentage_snapshot' => 20],
            ['type' => 'operational_expense', 'description' => 'November costs', 'amount' => 10000, 'transaction_date' => '2026-11-02', 'category_id' => $categories['operational_expense']->id],
        ]);

        $ledger = app(FinanceReconciler::class)->calculate($user);
        $this->assertSame(0, $ledger['periods']->get('2026-10')['net_inflow']);
        $this->assertSame(20000, $ledger['periods']->get('2026-10')['operational_deficit']);
        $this->assertSame(20000, $ledger['periods']->get('2026-11')['net_inflow']);
        $this->assertSame(0, $ledger['operational_deficit']);
        $this->assertSame(4000, $ledger['spending_wallet']);
    }

    public function test_used_category_cannot_be_deleted_or_changed_to_another_type(): void
    {
        $user = User::factory()->create();
        $income = $this->categoriesFor($user)['income'];
        $this->actingAs($user);
        $this->record('income', 'Salary', 100000, $income);

        $this->delete(route('categories.destroy', $income))->assertSessionHasErrors('category');
        $this->put(route('categories.update', $income), [
            'name' => 'Salary',
            'type' => 'personal_expense',
            'color' => '#254d3e',
        ])->assertSessionHasErrors('type');

        $this->assertDatabaseHas('categories', ['id' => $income->id, 'type' => 'income']);
    }

    public function test_main_finance_pages_and_csv_export_render_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (['/', '/transaksi', '/transaksi/baru', '/kategori', '/spending-wallet', '/protected-funds', '/pengaturan', '/laporan'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->get('/laporan/export?year=2026&month=12')
            ->assertOk()
            ->assertDownload('laporan-2026-12.csv');
    }

    private function categoriesFor(User $user): array
    {
        return [
            'income' => Category::create(['user_id' => $user->id, 'name' => 'Income', 'type' => 'income', 'color' => '#25805a']),
            'operational_expense' => Category::create(['user_id' => $user->id, 'name' => 'Operations', 'type' => 'operational_expense', 'color' => '#bd9143']),
            'personal_expense' => Category::create(['user_id' => $user->id, 'name' => 'Personal', 'type' => 'personal_expense', 'color' => '#d47d61']),
        ];
    }

    private function record(string $type, string $description, int $amount, Category $category): Transaction
    {
        $this->post('/transaksi', [
            'type' => $type,
            'description' => $description,
            'amount' => $amount,
            'transaction_date' => now()->toDateString(),
            'category_id' => $category->id,
        ])->assertRedirect(route('transactions.index'))->assertSessionHasNoErrors();

        return Transaction::where('description', $description)->firstOrFail();
    }
}
