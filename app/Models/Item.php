<?php

namespace App\Models;

use App\Models\Concerns\HasImmutableAttributes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed>|null $data
 */
#[Fillable([
    'internal_id',
    'category_id',
    'display_name',
    'material',
    'enabled',
    'definition_version',
    'data',
    'created_by_player_uuid',
    'created_by_user_uuid',
])]
class Item extends Model
{
    use HasImmutableAttributes;

    private const COC_CARD = 'carbonnetwork:coc_card';

    /**
     * Whether staff may set the item ready for a player. Cards belong to an account or a company, and money must come
     * from a bank account. ItemGiveService in Cities has the same rule.
     */
    public function isGrantable(): bool
    {
        return $this->enabled
            && $this->internal_id !== self::COC_CARD
            && ! isset($this->data['cash'])
            && ! isset($this->data['account_reference']);
    }

    /** Returns the name without the colors of Minecraft. */
    public function plainName(): string
    {
        return strip_tags($this->display_name);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'definition_version' => 'integer',
            'data' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    protected function immutableAttributes(): array
    {
        return ['internal_id'];
    }

    /** @return BelongsTo<ItemCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function creatorPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'created_by_player_uuid', 'uuid');
    }

    /** @return BelongsTo<User, $this> */
    public function creatorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_uuid', 'uuid');
    }

    /** @return HasMany<PlayerGrant, $this> */
    public function playerGrants(): HasMany
    {
        return $this->hasMany(PlayerGrant::class);
    }
}
