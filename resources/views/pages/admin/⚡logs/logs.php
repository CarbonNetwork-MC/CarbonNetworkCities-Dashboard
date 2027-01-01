<?php

use App\Enums\AuditSource;
use App\Enums\Profession;
use App\Models\AuditLog;
use App\Models\BankCard;
use App\Models\CompanyHistory;
use App\Models\GivenItem;
use App\Models\Player;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Lang;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shows what staff did. Nothing can be changed here. */
new class extends Component
{
    use WithPagination;

    private const TABS = ['audit', 'items', 'companies', 'cards'];

    private const FILTERS = ['actor', 'player', 'type', 'source', 'company', 'from', 'until'];

    #[Url(except: 'audit')]
    public string $tab = 'audit';

    #[Url(except: '')]
    public string $actor = '';

    #[Url(except: '')]
    public string $player = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $source = '';

    #[Url(except: '')]
    public string $company = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $until = '';

    public function updated(string $property): void
    {
        if ($property === 'tab' || in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    public function render()
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'audit';
        }

        [$query, $row] = match ($this->tab) {
            'audit' => $this->audit(),
            'items' => $this->items(),
            'companies' => $this->companies(),
            'cards' => $this->cards(),
        };
        $page = $query
            ->when($this->day($this->from), fn (Builder $query, $day) => $query->where('created_at', '>=', $day))
            ->when($this->day($this->until), fn (Builder $query, $day) => $query->where('created_at', '<', $day->addDay()))
            ->orderByDesc('id')
            ->simplePaginate(25);

        return $this->view([
            'page' => $page,
            // Every row has the same columns, named after their text in the language files.
            'rows' => $page->getCollection()->map(fn (Model $log): array => [
                'id' => $log->getKey(),
                'cells' => ['time' => $log->created_at?->format('d-m-Y H:i:s'), ...$row($log)],
                'before' => $log instanceof AuditLog ? $log->before : null,
                'after' => $log instanceof AuditLog ? $log->after : null,
            ]),
            'tabs' => self::TABS,
            'types' => array_keys(__('dashboard.logs.types')),
            'sources' => AuditSource::cases(),
        ])->title(__('dashboard.logs.title'));
    }

    /** @return array{Builder<AuditLog>, Closure(AuditLog): array<string, string|null>} */
    private function audit(): array
    {
        return [
            AuditLog::query()
                ->with(['actorPlayer', 'actorUser', 'player'])
                ->when($this->actor !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereHas('actorPlayer', fn (Builder $query) => Search::contains($query, 'username', $this->actor))
                    ->orWhereHas('actorUser', fn (Builder $query) => Search::contains($query, 'name', $this->actor))))
                ->when($this->player !== '', $this->named('player', $this->player))
                ->when($this->type !== '', fn (Builder $query) => $query->where('subject_type', $this->type))
                ->when($this->source !== '', fn (Builder $query) => $query->where('source', $this->source)),
            fn (AuditLog $log): array => [
                'actor' => $log->actorUser->name ?? $this->who($log->actorPlayer),
                'source' => __('dashboard.logs.sources.'.$log->source->value),
                // Cities can have a newer action than the language files.
                'action' => Lang::has("dashboard.logs.actions.{$log->action}")
                    ? __("dashboard.logs.actions.{$log->action}", ['profession' => $this->profession($log)])
                    : $log->action,
                'subject' => $log->subject,
                'player' => $log->player?->username,
            ],
        ];
    }

    /** @return array{Builder<GivenItem>, Closure(GivenItem): array<string, string|null>} */
    private function items(): array
    {
        return [
            GivenItem::query()
                ->with(['giver', 'item', 'player'])
                ->when($this->actor !== '', $this->named('giver', $this->actor))
                ->when($this->player !== '', $this->named('player', $this->player)),
            fn (GivenItem $log): array => [
                'actor' => $this->who($log->giver),
                'item' => $log->item->plainName(),
                'quantity' => (string) $log->quantity,
                'player' => $log->player?->username,
            ],
        ];
    }

    /** @return array{Builder<CompanyHistory>, Closure(CompanyHistory): array<string, string|null>} */
    private function companies(): array
    {
        return [
            CompanyHistory::query()
                ->with(['actor', 'company', 'player'])
                ->when($this->actor !== '', $this->named('actor', $this->actor))
                ->when($this->player !== '', $this->named('player', $this->player))
                ->when($this->company !== '', fn (Builder $query) => $query->whereHas(
                    'company',
                    fn (Builder $query) => Search::contains($query, 'name', $this->company),
                )),
            fn (CompanyHistory $log): array => [
                'actor' => $this->who($log->actor),
                'action' => __('dashboard.logs.company_actions.'.$log->action->value),
                'company' => $log->company->name,
                'player' => $log->player?->username,
                'role' => $log->role ? __('dashboard.logs.roles.'.$log->role->value) : null,
            ],
        ];
    }

    /** @return array{Builder<BankCard>, Closure(BankCard): array<string, string|null>} */
    private function cards(): array
    {
        return [
            BankCard::query()
                ->with(['company', 'issuer', 'player'])
                ->when($this->actor !== '', $this->named('issuer', $this->actor))
                ->when($this->player !== '', $this->named('player', $this->player)),
            fn (BankCard $log): array => [
                'actor' => $this->who($log->issuer),
                'card' => __('dashboard.logs.cards.'.($log->company ? 'company' : 'personal')),
                'belongs_to' => $log->company->name ?? "#{$log->personal_bank_account_id}",
                'player' => $log->player?->username,
            ],
        ];
    }

    /** The profession that a change is about, for the texts that name it. */
    private function profession(AuditLog $log): string
    {
        $key = (string) ($log->after['profession'] ?? '');

        return Profession::tryFrom($key)?->label() ?? $key;
    }

    /** Finds rows by the username of one of their players. */
    private function named(string $relation, string $username): Closure
    {
        return fn (Builder $query) => $query->whereHas(
            $relation,
            fn (Builder $query) => Search::contains($query, 'username', $username),
        );
    }

    /** The log cannot tell the console from someone who was removed. */
    private function who(?Player $player): string
    {
        return $player->username ?? __('dashboard.logs.unknown_actor');
    }

    /** Returns the start of the day, or null when the browser sent something else. */
    private function day(string $value)
    {
        return Date::hasFormat($value, 'Y-m-d') ? Date::createFromFormat('!Y-m-d', $value) : null;
    }
};
