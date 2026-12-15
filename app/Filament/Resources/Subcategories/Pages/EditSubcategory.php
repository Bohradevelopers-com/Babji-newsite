<?php

namespace App\Filament\Resources\Subcategories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Filament\Resources\Subcategories\SubcategoryResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditSubcategory extends EditRecord
{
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
        return [
            Action::make('back')
                ->label('Back to '.$this->record->parent->name)
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn () => CategoryResource::getUrl('edit', ['record' => $this->record->parent_id])),
            CategoriesTable::guardedDelete(DeleteAction::make())
                ->successRedirectUrl(fn () => CategoryResource::getUrl('edit', ['record' => $this->record->parent_id])),
        ];
    }
}
