<?php

namespace App\Filament\Resources\Products\Pages\Concerns;

use App\Models\Category;

/**
 * The product form shows Category → Subcategory → Child category as three dependent selects
 * (none of them are product columns). They are stored in the category_product pivot: every
 * level of the chosen chain is attached, so a product also appears under its parent categories.
 */
trait SyncsProductCategories
{
    protected function syncCategoryChain(): void
    {
        $ids = collect([
            $this->data['category_id'] ?? null,
            $this->data['subcategory_id'] ?? null,
            $this->data['child_category_id'] ?? null,
        ])->filter()->map(fn ($id) => (int) $id)->unique()->values();

        // Only keep ids that really exist.
        $valid = Category::whereIn('id', $ids)->pluck('id')->all();
        $this->record->categories()->sync(array_values(array_intersect($ids->all(), $valid)));
        Category::flushMenuCache();
    }
}
