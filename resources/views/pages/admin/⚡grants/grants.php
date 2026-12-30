<?php

use App\Actions\Grants\AddGrant;
use App\Actions\Grants\RemoveGrant;
use App\Enums\DashboardPermission;
use App\Models\Item;
use App\Models\PlayerGrant;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    use WithPagination;

    private const STATUSES = ['unclaimed', 'claimed', 'all'];

    #[Url(except: '')]
    public string $player = '';

    #[Url(except: 'unclaimed')]
    public string $status = 'unclaimed';

    public string $username = '';

    public string $item_id = '';

    public string $quantity = '1';

    /** Stays the same until the grant is added, so sending the form twice adds one grant. */
    #[Locked]
    public string $requestId = '';

    public function mount(): void
    {
        $this->requestId = (string) Str::uuid();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['player', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function add(AddGrant $addGrant): void
    {
        $this->authorize(DashboardPermission::ManageGrants->value);
        $this->username = trim($this->username);
        $this->validate([
            'username' => ['required', 'string', 'max:16'],
            'item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'between:1,'.AddGrant::MAX_QUANTITY],
        ]);
        $grant = $addGrant->handle(
            auth()->user(), $this->username, (int) $this->item_id, (int) $this->quantity, $this->requestId,
        );

        Toaster::success(__('dashboard.grants.added', ['username' => $grant->player->username]));
        $this->reset('username', 'item_id', 'quantity');
        $this->requestId = (string) Str::uuid();
        $this->resetPage();
    }

    public function remove(int $grantId, RemoveGrant $removeGrant): void
    {
        $this->authorize(DashboardPermission::ManageGrants->value);

        if ($removeGrant->handle(auth()->user(), $grantId)) {
            Toaster::success(__('dashboard.grants.removed'));
        } else {
            Toaster::error(__('dashboard.grants.not_removable'));
        }
    }

    public function render()
    {
        if (! in_array($this->status, self::STATUSES, true)) {
            $this->status = 'unclaimed';
        }

        return $this->view([
            'grants' => PlayerGrant::query()
                ->with(['player', 'item'])
                ->when($this->player !== '', fn (Builder $query) => $query->whereHas(
                    'player',
                    fn (Builder $query) => Search::contains($query, 'username', $this->player),
                ))
                ->when($this->status === 'unclaimed', fn (Builder $query) => $query->whereNull('claimed_at'))
                ->when($this->status === 'claimed', fn (Builder $query) => $query->whereNotNull('claimed_at'))
                ->orderByDesc('id')
                ->simplePaginate(25),
            'items' => Item::query()->orderBy('internal_id')->get()->filter->isGrantable(),
            'statuses' => self::STATUSES,
        ])->title(__('dashboard.grants.title'));
    }
};
