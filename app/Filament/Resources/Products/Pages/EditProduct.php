<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Products\Pages\Concerns\SyncsProductCategories;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    use HasBackHeaderAction;
    use SyncsProductCategories;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction([
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Preselect the dependent category selects from the product's categories.
        $chain = $this->record->categoryChain()->values();
        $data['category_id'] = $chain->get(0)?->id;
        $data['subcategory_id'] = $chain->get(1)?->id;
        $data['child_category_id'] = $chain->get(2)?->id;

        return $data;
    }

    protected function afterSave(): void
    {
        $this->syncCategoryChain();
    }
}
