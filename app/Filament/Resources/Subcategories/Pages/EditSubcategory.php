<?php

namespace App\Filament\Resources\Subcategories\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Filament\Resources\Subcategories\SubcategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSubcategory extends EditRecord
{
    use HasBackHeaderAction;

    protected static string $resource = SubcategoryResource::class;

    public function getBreadcrumbs(): array
    {
        $parent = $this->record->parent;

        return [
            CategoryResource::getUrl('index') => 'Categories',
            CategoryResource::getUrl('edit', ['record' => $parent]) => $parent->name,
            '#' => $this->record->name,
        ];
    }

    protected function getHeaderActions(): array
    {
        $parentUrl = CategoryResource::getUrl('edit', ['record' => $this->record->parent_id]);

        return $this->withBackHeaderAction(
            [
                CategoriesTable::guardedDelete(DeleteAction::make())
                    ->successRedirectUrl($parentUrl),
            ],
            $parentUrl,
            'Back to '.$this->record->parent->name,
        );
    }
}
