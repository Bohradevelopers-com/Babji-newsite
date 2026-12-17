<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use App\Support\RegistersMediaUploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * Shared by the three category resources. $level: 1 = category, 2 = subcategory, 3 = child category.
 */
class CategoryForm
{
    public static function configure(Schema $schema, int $level = 1, bool $withParent = true): Schema
    {
        $noun = match ($level) {
            2 => 'subcategory',
            3 => 'child category',
            default => 'category',
        };

        return $schema
            ->components([
                Section::make(Str::ucfirst($noun))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        ...($withParent ? [self::parentSelect($level)] : []),
                        TextInput::make('name')
                            ->label(Str::ucfirst($noun).' name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state, string $operation) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state ?? ''));
                                }
                            }),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('sort')
                            ->label('Sort order')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Toggle::make('show_in_menu')
                            ->label('Show in menu')
                            ->default(true),
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                        RegistersMediaUploads::watch(
                            FileUpload::make('image')
                                ->image()
                                ->disk('public')
                                ->directory('categories')
                                ->visibility('public')
                                ->columnSpanFull(),
                            'categories'
                        ),
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('SEO')
                    ->columnSpanFull()
                    ->collapsed()
                    ->schema([
                        TextInput::make('seo_title')->label('Meta title')->maxLength(255),
                        Textarea::make('meta_keywords')->label('Meta keywords')->rows(2),
                        Textarea::make('seo_description')->label('Meta description')->maxLength(500)->rows(3),
                    ]),
            ]);
    }

    private static function parentSelect(int $level): Select|Component
    {
        if ($level === 1) {
            // A top-level category has no parent.
            return Hidden::make('parent_id')->default(null)->dehydrateStateUsing(fn () => null);
        }

        return Select::make('parent_id')
            ->label($level === 2 ? 'Category' : 'Subcategory')
            ->options(function () use ($level) {
                if ($level === 2) {
                    return Category::topLevel()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all();
                }

                return Category::subcategories()->with('parent')->orderBy('name')->get()
                    ->mapWithKeys(fn (Category $c) => [$c->id => $c->parent->name.' › '.$c->name])->all();
            })
            ->searchable()
            ->required()
            ->columnSpanFull();
    }
}
