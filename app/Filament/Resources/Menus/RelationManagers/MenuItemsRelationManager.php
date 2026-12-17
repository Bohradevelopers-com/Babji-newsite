<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Rules\SafeHttpUrl;
use App\Support\HomepageContent;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class MenuItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Menu items';

    protected static ?string $recordTitleAttribute = 'title';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->placeholder('e.g. Home, Products, About Us')
                ->columnSpanFull(),
            Select::make('type')
                ->label('Menu type')
                ->options(MenuItem::TYPES)
                ->required()
                ->live()
                ->native(false),
            TextInput::make('url')
                ->label('URL')
                ->placeholder('/products or https://…')
                ->visible(fn (Get $get) => $get('type') === 'custom')
                ->required(fn (Get $get) => $get('type') === 'custom')
                ->rule(new SafeHttpUrl)
                ->maxLength(500),
            Select::make('page_id')
                ->label('Select page')
                ->options(fn () => Page::query()->orderBy('sort')->orderBy('title')->pluck('title', 'id')->all())
                ->searchable()
                ->visible(fn (Get $get) => $get('type') === 'page')
                ->required(fn (Get $get) => $get('type') === 'page'),
            Select::make('category_id')
                ->label('Select category')
                ->options(fn () => Category::query()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->visible(fn (Get $get) => $get('type') === 'category')
                ->required(fn (Get $get) => $get('type') === 'category'),
            Select::make('parent_id')
                ->label('Parent menu (optional)')
                ->options(fn (?MenuItem $record): array => $this->parentOptions($record))
                ->searchable()
                ->placeholder('None (top level)'),
            Select::make('target')
                ->options([
                    '_self' => 'Same window',
                    '_blank' => 'New tab',
                ])
                ->default('_self')
                ->required()
                ->native(false),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            TextInput::make('css_class')->label('CSS class')->maxLength(120),
            TextInput::make('sort')->label('Sort order')->numeric()->default(0)->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('type')->badge()->formatStateUsing(fn (?string $state) => MenuItem::TYPES[$state] ?? $state),
                TextColumn::make('url')->label('URL')->limit(40)->placeholder('—')
                    ->formatStateUsing(function (MenuItem $record): string {
                        return match ($record->type) {
                            'none' => '—',
                            'page' => $record->page?->slug ? '/'.ltrim(HomepageContent::pagePath($record->page->slug), '/') : '—',
                            'category' => $record->category?->slug ? 'category:'.$record->category->slug : '—',
                            default => $record->url ?: '—',
                        };
                    }),
                TextColumn::make('parent.title')->label('Parent')->placeholder('—'),
                TextColumn::make('sort')->label('Sort')->badge(),
                ToggleColumn::make('is_active')->label('Active'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add new item'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    /** Top-level items that can be parents — exclude the record being edited. */
    protected function parentOptions(?MenuItem $record = null): array
    {
        $menuId = $this->getOwnerRecord()->getKey();

        return MenuItem::query()
            ->where('menu_id', $menuId)
            ->whereNull('parent_id')
            ->when($record?->getKey(), fn ($q, $id) => $q->where('id', '!=', $id))
            ->orderBy('sort')
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }
}
