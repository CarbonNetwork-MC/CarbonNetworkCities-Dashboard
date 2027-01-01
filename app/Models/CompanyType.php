<?php

namespace App\Models;

use App\Enums\CompanyFunction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CompanyFunction $function
 * @property string $fee
 * @property list<string> $plot_types values of PlotType
 */
#[Fillable(['code', 'name', 'function', 'fee', 'is_requestable', 'sells_everything', 'plot_types'])]
class CompanyType extends Model
{
    protected function casts(): array
    {
        return [
            'function' => CompanyFunction::class,
            'fee' => 'decimal:2',
            'is_requestable' => 'boolean',
            'sells_everything' => 'boolean',
            'plot_types' => 'array',
        ];
    }

    /** Whether a company of this type can get the item as a new product. A holding sells nothing itself. */
    public function sells(Item $item): bool
    {
        return $this->function !== CompanyFunction::Holding
            && ($this->sells_everything || $this->categories->contains($item->category_id));
    }

    public function fits(Plot $plot): bool
    {
        return in_array($plot->type->value, $this->plot_types, true);
    }

    /** @return array<string, mixed> */
    public function auditValues(): array
    {
        return [
            ...$this->only(['name', 'fee', 'is_requestable', 'sells_everything']),
            'plot_types' => implode(', ', $this->plot_types),
            'categories' => $this->categories()->orderBy('item_categories.id')->pluck('internal_key')->implode(', '),
        ];
    }

    /** @return BelongsToMany<ItemCategory, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ItemCategory::class, 'company_type_item_category');
    }

    /** @return HasMany<Company, $this> */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }
}
