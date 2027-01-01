<?php

namespace App\Actions\Shop;

use App\Actions\Salaries\StoreEarnings;
use App\Enums\BankTransactionType;
use App\Enums\StockChangeReason;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanySale;
use App\Models\Player;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pays or cancels an open sale. The customer pays in the game, so no money moves here. */
class FinishSale
{
    /** Cities stores who paid in the data of the transaction. */
    public const PAYER = 'data->customer_player_uuid';

    /**
     * Finds the PIN payments that can pay for the sale. They are newer than the sale. Tickets that Cities sold for the
     * municipality are no payments for a sale.
     *
     * An employee only uses payments that they asked for in the game and that the customer of the sale made. The owner and
     * managers can use every payment. A sale from before customers were stored has no customer to compare.
     *
     * @return Builder<CompanyBankTransaction>
     */
    public static function payments(Company $company, Player $player, CompanySale $sale): Builder
    {
        return CompanyBankTransaction::query()
            ->whereIn('company_bank_account_id', $company->bankAccounts()->select('id'))
            ->where('type', BankTransactionType::PaymentReceived)
            ->whereNull('data->transport_destination_id')
            ->where('id', '>', $sale->after_transaction_id)
            ->where('amount', '>=', $sale->total)
            ->whereDoesntHave('sale')
            ->when($company->roleOf($player) === 'employee', fn (Builder $query) => $query
                ->where('player_uuid', $player->uuid)
                ->when($sale->customer_player_uuid !== null, fn (Builder $query) => $query
                    ->where(self::PAYER, $sale->customer_player_uuid)));
    }

    /**
     * Also stores the salary and tips of this sale.
     *
     * @throws ValidationException when the payment is used already, is too low, or the sale is not open
     */
    public function pay(Player $player, int $companyId, int $saleId, int $transactionId): void
    {
        DB::transaction(function () use ($player, $companyId, $saleId, $transactionId): void {
            $company = Shop::lock($player, $companyId);
            $sale = Shop::openSale($company, $player, $saleId);
            $payment = self::payments($company, $player, $sale)->find($transactionId);
            if ($payment === null || Money::toCents($payment->amount) < Money::toCents($sale->total)) {
                throw ValidationException::withMessages(['sale' => __('dashboard.shop.payment_unavailable')]);
            }
            $sale->update(['company_bank_transaction_id' => $payment->id, 'paid_at' => now()]);
            StoreEarnings::handle($company, $sale, $payment);
        });
    }

    /**
     * Puts the items back in the stock.
     *
     * @throws ValidationException when the sale is not open
     */
    public function cancel(Player $player, int $companyId, int $saleId): void
    {
        DB::transaction(function () use ($player, $companyId, $saleId): void {
            $company = Shop::lock($player, $companyId);
            $sale = Shop::openSale($company, $player, $saleId);
            $products = $company->products()->with('item')->orderBy('id')->lockForUpdate()->get()->keyBy('item_id');
            foreach ($sale->items as $line) {
                // Staff cannot remove a product with an open sale.
                Shop::changeStock(
                    $products->get($line->item_id), $player, StockChangeReason::SaleCancelled, $line->quantity, 'sale', $sale,
                );
            }
            $sale->update(['cancelled_at' => now()]);
        });
    }
}
