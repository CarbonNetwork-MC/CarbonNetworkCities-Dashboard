<?php

namespace App\Models;

use App\Enums\ItemKind;
use App\Models\Concerns\HasImmutableAttributes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
            && $this->kind() !== ItemKind::Card
            && $this->kind() !== ItemKind::Cash;
    }

    /** Whether players can sell the item to a trader. TraderService in Cities has the same rule. */
    public function isSellable(): bool
    {
        return $this->enabled && in_array($this->kind(), [ItemKind::Regular, ItemKind::Tool], true);
    }

    public function kind(): ItemKind
    {
        return match (true) {
            $this->internal_id === self::COC_CARD, isset($this->data['account_reference']) => ItemKind::Card,
            isset($this->data['cash']) => ItemKind::Cash,
            isset($this->data['food']) => ItemKind::Food,
            isset($this->data['tool']) => ItemKind::Tool,
            default => ItemKind::Regular,
        };
    }

    /** Returns the ID of the item that this food turns into, or null when it stays food or is no food. */
    public function spoiledItemId(): ?int
    {
        return $this->data['food']['spoiled_item_definition_id'] ?? null;
    }

    /** Whether spoiled food can turn into this item. ItemDefinitionCache in Cities refuses food and items that are off. */
    public function canReplaceFood(): bool
    {
        return $this->enabled && $this->kind() === ItemKind::Regular;
    }

    /** @return array<string, scalar|null> */
    public function auditValues(): array
    {
        $data = $this->data ?? [];
        $values = [
            'name' => $this->display_name,
            'category' => $this->category->display_name,
            'material' => $this->material,
            'lore' => implode(' | ', $data['lore'] ?? []),
            'item_model' => $data['item_model'] ?? null,
            'countries' => $this->countries()->orderBy('iso')->pluck('iso')->implode(', '),
        ];
        foreach (['placement', 'food', 'tool'] as $part) {
            foreach ($data[$part] ?? [] as $key => $value) {
                $values["{$part}.{$key}"] = is_bool($value) ? ($value ? 'yes' : 'no') : $value;
            }
        }

        return array_filter($values, fn (mixed $value): bool => $value !== null && $value !== '');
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

    /**
     * Where the item comes from. Without countries it comes from everywhere.
     *
     * @return BelongsToMany<Country, $this>
     */
    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class);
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
