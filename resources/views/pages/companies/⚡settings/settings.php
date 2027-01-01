<?php

use App\Actions\Salaries\SaveSalarySettings;
use App\Actions\Salaries\StoreEarnings;
use App\Actions\Wholesale\SaveDeliveryFee;
use App\Enums\TipScheme;
use App\Models\Company;
use App\Models\Player;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets the owner and managers choose what employees earn. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    public string $percentage = '';

    public string $tipScheme = '';

    /** Only for a wholesaler. Empty when it receives no orders from other countries. */
    public string $deliveryFee = '';

    /** Only for a wholesaler. Empty when it does not bring orders to the buyer. */
    public string $shopDeliveryFee = '';

    /** @var array<string, string|null> by the UUID of the employee; empty for the percentage of the company */
    public array $own = [];

    public function mount(string $company): void
    {
        $this->companyId = $company;
        $current = $this->company();
        $this->percentage = $current->salary_percentage;
        $this->tipScheme = $current->tip_scheme->value;
        $this->deliveryFee = (string) $current->delivery_fee;
        $this->shopDeliveryFee = (string) $current->shop_delivery_fee;
        foreach ($current->employees as $employee) {
            $this->own[$employee->uuid] = $employee->pivot->salary_percentage === null
                ? '' : StoreEarnings::percentage($current, $employee);
        }
    }

    public function save(SaveSalarySettings $saveSalarySettings): void
    {
        $this->percentage = Money::normalize($this->percentage);
        $this->own = array_map(fn (?string $value): string => Money::normalize((string) $value), $this->own);
        $rules = ['regex:'.Money::PRICE_PATTERN, 'numeric', 'between:0,100'];
        $this->validate([
            'percentage' => ['bail', 'required', ...$rules],
            'tipScheme' => ['required', Rule::enum(TipScheme::class)],
            'own.*' => ['bail', 'nullable', ...$rules],
        ], [
            'percentage.regex' => __('dashboard.salary.percentage_format'),
            'own.*.regex' => __('dashboard.salary.percentage_format'),
        ], [
            'percentage' => __('dashboard.salary.percentage'), 'own.*' => __('dashboard.salary.percentage'),
            'tipScheme' => __('dashboard.salary.tip_scheme'),
        ]);
        $saveSalarySettings->handle(
            $this->player(), (int) $this->companyId, $this->percentage, TipScheme::from($this->tipScheme),
            array_map(fn (string $value): ?string => $value === '' ? null : $value, $this->own),
        );
        Toaster::success(__('dashboard.companies.saved'));
    }

    public function saveDelivery(SaveDeliveryFee $saveDeliveryFee): void
    {
        $this->deliveryFee = Money::normalize($this->deliveryFee);
        $this->shopDeliveryFee = Money::normalize($this->shopDeliveryFee);
        $this->validate(
            array_fill_keys(['deliveryFee', 'shopDeliveryFee'], ['nullable', 'regex:'.Money::PRICE_PATTERN]),
            ['regex' => __('dashboard.bank.amount_format')],
        );
        $saveDeliveryFee->handle(
            $this->player(), (int) $this->companyId, $this->deliveryFee === '' ? null : $this->deliveryFee,
            $this->shopDeliveryFee === '' ? null : $this->shopDeliveryFee,
        );
        Toaster::success(__('dashboard.companies.saved'));
    }

    public function render()
    {
        $company = $this->company();

        return $this->view([
            'company' => $company,
            'self' => $this->player()->uuid,
            'employees' => $company->employees->sortBy(fn (Player $employee) => strtolower($employee->username)),
        ])->title(__('dashboard.salary.settings').': '.$company->name);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }

    private function company(): Company
    {
        return Company::query()->managedBy($this->player())->with('employees')->findOrFail($this->companyId);
    }
};
