<?php

use App\Actions\Companies\ReadNotifications;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Support\CompanyNotifications;
use App\Support\WeekOverview;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Shows players a company they own or work at. Only the owner and managers see its money. */
new class extends Component
{
    /** The products that need attention most. The products page has all of them. */
    private const SHOWN_PRODUCTS = 8;

    private const SHOWN_NOTIFICATIONS = 30;

    #[Locked]
    public string $companyId;

    public function mount(string $company): void
    {
        $this->companyId = $company;
    }

    public function read(ReadNotifications $readNotifications, ?int $notificationId = null): void
    {
        $readNotifications->handle(auth()->user()->accountLink->player, (int) $this->companyId, $notificationId);
    }

    /** Checks the role on every request, because someone can be fired while the page is open. */
    public function render()
    {
        $player = auth()->user()->accountLink->player;
        $company = Company::query()->workedAtBy($player)->with(['owner', 'employees', 'type', 'country', 'holding.employees'])->findOrFail($this->companyId);
        $role = $company->roleOf($player);
        $isManager = $role !== 'employee';
        $products = $company->products()->with('item')->get()->sortBy([
            fn (CompanyProduct $a, CompanyProduct $b): int => $this->urgency($a) <=> $this->urgency($b),
            fn (CompanyProduct $a, CompanyProduct $b): int => $a->item->plainName() <=> $b->item->plainName(),
        ]);

        return $this->view([
            'company' => $company,
            'role' => $role,
            'isManager' => $isManager,
            'notifications' => $isManager
                ? $company->notifications()->with(['item', 'order.buyer', 'order.wholesaler', 'order.receiver', 'order.plot', 'order.driver', 'readBy'])
                    ->where(fn (Builder $query) => $query->whereNull('read_at')
                        ->orWhere('read_at', '>=', now()->subDays(CompanyNotifications::DAYS_AFTER_READING)))
                    ->orderByRaw('read_at IS NOT NULL')->orderByDesc('created_at')->orderByDesc('id')
                    ->limit(self::SHOWN_NOTIFICATIONS)->get()
                : collect(),
            'products' => $products->take(self::SHOWN_PRODUCTS),
            'moreProducts' => max(0, $products->count() - self::SHOWN_PRODUCTS),
            'week' => WeekOverview::of($company),
            'employees' => $company->employees->sortBy([
                fn ($a, $b): int => $b->pivot->role <=> $a->pivot->role,
                fn ($a, $b): int => strcasecmp($a->username, $b->username),
            ]),
            'accounts' => $isManager ? $company->bankAccounts()->orderBy('id')->get() : collect(),
            'consoles' => $isManager ? $company->pinConsoles()->with(['plot', 'companyBankAccount'])->orderBy('id')->get() : collect(),
        ])->title($company->name);
    }

    private function urgency(CompanyProduct $product): int
    {
        return match ($product->stockLevel()) {
            'critical' => 0,
            'low' => 1,
            default => 2,
        };
    }
};
