<?php

namespace App\Actions\Items;

use App\Enums\AuditAction;
use App\Models\ItemCategory;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

class SaveCategory
{
    public function __construct(private readonly ChangeItems $changeItems) {}

    /**
     * Creates a category, or changes one. The key only counts for a new category.
     *
     * @param  int|null  $categoryId  null for a new category
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the key or name is in use
     */
    public function handle(User $actor, ?int $categoryId, string $key, string $name, string $material): bool
    {
        return $this->changeItems->handle(function () use ($actor, $categoryId, $key, $name, $material): ?ItemCategory {
            // Locks every category, so two new categories cannot get the same key.
            $categories = ItemCategory::query()->orderBy('id')->lockForUpdate()->get();
            $category = $categoryId === null
                ? (new ItemCategory(['internal_key' => $key]))->creatorUser()->associate($actor)
                : $categories->findOrFail($categoryId);
            $others = $categories->where('id', '!==', $category->id);
            if (! $category->exists && $others->contains('internal_key', $key)) {
                throw ValidationException::withMessages(['key' => __('dashboard.items.key_taken')]);
            }
            if ($others->contains(fn (ItemCategory $other): bool => mb_strtolower($other->display_name) === mb_strtolower($name))) {
                throw ValidationException::withMessages(['name' => __('dashboard.lists.name_taken')]);
            }

            $before = $category->exists ? $category->auditValues() : null;
            $category->fill(['display_name' => $name, 'icon_material' => $material]);
            if (! $category->isDirty()) {
                return null;
            }

            $category->save();
            $after = $category->auditValues();
            StaffAudit::record(
                $actor, $before === null ? AuditAction::ItemCategoryCreated : AuditAction::ItemCategoryChanged, $category,
                before: $before === null ? null : array_diff_assoc($before, $after),
                after: $before === null ? $after : array_diff_assoc($after, $before),
            );

            return $category;
        }) !== null;
    }
}
