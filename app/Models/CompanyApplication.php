<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The request of a player to register a company.
 *
 * @property ApplicationStatus $status
 * @property string $fee
 */
#[Fillable([
    'player_uuid', 'company_type_id', 'plot_id', 'name', 'motivation', 'fee', 'status', 'reason',
    'reviewed_by_user_uuid', 'reviewed_at', 'company_id',
])]
class CompanyApplication extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'fee' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @param  Builder<CompanyApplication>  $query */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', ApplicationStatus::open());
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return BelongsTo<CompanyType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CompanyType::class, 'company_type_id');
    }

    /**
     * Is null when the plot was deleted.
     *
     * @return BelongsTo<Plot, $this>
     */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_uuid', 'uuid');
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
