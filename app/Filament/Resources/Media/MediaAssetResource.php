<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\CreateMediaAsset;
use App\Filament\Resources\Media\Pages\EditMediaAsset;
use App\Filament\Resources\Media\Pages\ListMediaAssets;
use App\Models\MediaAsset;
use App\Support\MediaLibrary;
use App\Support\RegistersMediaUploads;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Media';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Media library';

    protected static ?string $slug = 'library';

    protected static ?string $modelLabel = 'media asset';

    protected static ?string $pluralModelLabel = 'media assets';

    protected static ?string $recordTitleAttribute = 'filename';

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageContent() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            RegistersMediaUploads::watch(
                FileUpload::make('path')
                    ->label('File')
                    ->image()
                    ->disk('public')
                    ->directory('media')
                    ->visibility('public')
                    ->required()
                    ->columnSpanFull(),
                'media',
                removeIndex: false,
            ),
            TextInput::make('alt')->label('Alt text')->maxLength(255),
            TextInput::make('collection')->maxLength(100)->placeholder('media'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('path')->label('Preview')->disk('public'),
                TextColumn::make('filename')->searchable()->sortable(),
                TextColumn::make('usage')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn (MediaAsset $record): string => MediaLibrary::isInUse($record->path) ? 'Active' : 'Inactive')
                    ->color(fn (string $state): string => $state === 'Active' ? 'success' : 'gray')
                    ->tooltip(fn (MediaAsset $record): string => MediaLibrary::isInUse($record->path)
                        ? 'Referenced somewhere on the site'
                        : 'Not used on any page, product, brand, category, testimonial, or homepage setting'),
                TextColumn::make('collection')->badge()->sortable()->searchable(),
                TextColumn::make('size')
                    ->label('Size')
                    ->formatStateUsing(fn (MediaAsset $record): string => $record->human_size)
                    ->sortable(),
                TextColumn::make('mime_type')->label('MIME')->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('usage')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->query(function ($query, array $data) {
                        $value = $data['value'] ?? null;
                        if (! filled($value)) {
                            return $query;
                        }
                        $used = array_keys(MediaLibrary::usedPaths());
                        if ($value === 'active') {
                            return $query->whereIn('path', $used);
                        }

                        return $query->whereNotIn('path', $used !== [] ? $used : ['__none__']);
                    }),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaAssets::route('/'),
            'create' => CreateMediaAsset::route('/create'),
            'edit' => EditMediaAsset::route('/{record}/edit'),
        ];
    }
}
