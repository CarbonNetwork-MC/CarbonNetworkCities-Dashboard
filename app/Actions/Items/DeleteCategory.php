<?php

namespace App\Actions\Items;

use App\Enums\AuditAction;
use App\Models\ItemCategory;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

class DeleteCategory
{
    public function __construct(private readonly ChangeItems $changeItems) {}

    /**
     * Deletes a category and moves its items to another one.
     *
     * @param  int|null  $targetId  only needed when the category has items
     *
     * @throws ValidationException when there is no category for the items
     */
    public function handle(User $actor, int $categoryId, ?int $targetId): void
    {
        $this->changeItems->handle(function () use ($actor, $categoryId, $targetId): ItemCategory {
            $categories = ItemCategory::query()->orderBy('id')->lockForUpdate()->get();
            $category = $categories->findOrFail($categoryId);
            $before = [...$category->auditValues(), 'items' => $category->items()->count()];
            $target = $before['items'] === 0 ? null : $categories->where('id', '!==', $category->id)->find($targetId);
            if ($before['items'] > 0 && $target === null) {
                throw ValidationException::withMessages(['target' => __('dashboard.items.categories.target_needed')]);
            }

            if ($target !== null) {
                $category->items()->update(['category_id' => $target->id]);
            }
            $category->delete();
            StaffAudit::record(
                $actor, AuditAction::ItemCategoryDeleted, $category,
                before: $before, after: $target === null ? null : ['items_moved_to' => $target->display_name],
            );

            return $category;
        });
    }
}
