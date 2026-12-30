<?php

namespace App\Http\Controllers;

use App\Actions\Grants\AddGrant;
use App\Actions\Grants\RemoveGrant;
use App\Http\Requests\AddGrantRequest;
use App\Models\Item;
use App\Models\PlayerGrant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Masmerise\Toaster\Toaster;

class GrantController extends Controller
{
    private const STATUSES = ['unclaimed', 'claimed', 'all'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'player' => ['nullable', 'string', 'max:16'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $player = $filters['player'] ?? '';
        $status = $filters['status'] ?? 'unclaimed';

        return view('grants', [
            'grants' => PlayerGrant::query()
                ->with(['player', 'item'])
                ->when($player !== '', fn (Builder $query) => $query->whereHas(
                    'player',
                    // SQLite and MariaDB do not share a default escape character. A name often has an underscore.
                    fn (Builder $query) => $query->whereRaw(
                        "username LIKE ? ESCAPE '!'",
                        ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $player).'%'],
                    ),
                ))
                ->when($status === 'unclaimed', fn (Builder $query) => $query->whereNull('claimed_at'))
                ->when($status === 'claimed', fn (Builder $query) => $query->whereNotNull('claimed_at'))
                ->orderByDesc('id')
                ->simplePaginate(25)
                ->withQueryString(),
            'items' => Item::query()->orderBy('internal_id')->get()->filter->isGrantable(),
            'player' => $player,
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(AddGrantRequest $request, AddGrant $addGrant): RedirectResponse
    {
        $grant = $addGrant->handle(
            $request->user(),
            $request->string('username')->toString(),
            $request->integer('item_id'),
            $request->integer('quantity'),
            $request->string('request_id')->toString(),
        );

        Toaster::success(__('dashboard.grants.added', ['username' => $grant->player->username]));

        return redirect()->route('grants.index');
    }

    public function destroy(Request $request, int $grant, RemoveGrant $removeGrant): RedirectResponse
    {
        if ($removeGrant->handle($request->user(), $grant)) {
            Toaster::success(__('dashboard.grants.removed'));
        } else {
            Toaster::error(__('dashboard.grants.not_removable'));
        }

        return back(fallback: route('grants.index'));
    }
}
