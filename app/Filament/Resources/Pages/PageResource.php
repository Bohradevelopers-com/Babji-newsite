<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Support\HomepageContent;
use App\Support\RegistersMediaUploads;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * CMS pages — single scrolling form (no tabs), WYSIWYG content like the Menta portal structure.
 */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Pages';

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageContent() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        Group::make([
                            Section::make('Basic information')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Page title')
                                        ->required()
                                        ->maxLength(255)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($set, ?string $state, string $operation): void {
                                            if ($operation === 'create') {
                                                $set('slug', Str::slug($state ?? ''));
                                            }
                                        })
                                        ->helperText('Main heading on the page.'),
                                    TextInput::make('slug')
                                        ->label('Slug')
                                        ->validationAttribute('slug')
                                        ->required()
                                        ->maxLength(255)
                                        ->unique(ignoreRecord: true)
                                        ->prefix('/')
                                        ->helperText('Known pages use short paths (/about); others use /page/{slug}.'),
                                    Select::make('template')
                                        ->label('Page type')
                                        ->options(Page::TEMPLATES)
                                        ->default('default')
                                        ->required()
                                        ->native(false)
                                        ->helperText('Standard page, or a form layout (contact / quote / trade).'),
                                    TextInput::make('eyebrow')
                                        ->label('Eyebrow')
                                        ->maxLength(255)
                                        ->helperText('Small label above the page title (optional).'),
                                ]),

                            Section::make('Page content')
                                ->schema([
                                    RichEditor::make('content')
                                        ->label('Content')
                                        ->columnSpanFull()
                                        ->toolbarButtons([
                                            ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link', 'textColor'],
                                            ['h2', 'h3', 'h4', 'paragraph'],
                                            ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                                            ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                                            ['table', 'attachFiles', 'horizontalRule', 'clearFormatting'],
                                            ['undo', 'redo'],
                                        ])
                                        ->fileAttachmentsDisk('public')
                                        ->fileAttachmentsDirectory('pages/content')
                                        ->fileAttachmentsVisibility('public')
                                        ->extraInputAttributes(['style' => 'min-height: 280px'])
                                        ->helperText('Use the rich text editor to format your content.'),
                                ]),

                            Section::make('Custom code')
                                ->description('Optional CSS/JS that applies only on this page. Admin only.')
                                ->collapsed()
                                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                                ->schema([
                                    Textarea::make('custom_css')
                                        ->label('Custom CSS')
                                        ->rows(5)
                                        ->placeholder('/* Add your custom CSS here. This will only apply to this page. */'),
                                    Textarea::make('custom_js')
                                        ->label('Custom JavaScript')
                                        ->rows(5)
                                        ->placeholder('// Add your custom JavaScript here. This will only apply to this page.'),
                                ]),
                        ])
                            ->columns(1)
                            ->columnSpan(['default' => 1, 'lg' => 2]),

                        Group::make([
                            Section::make('Hero image')
                                ->schema([
                                    RegistersMediaUploads::watch(
                                        FileUpload::make('hero_image')
                                            ->label('Hero image')
                                            ->image()
                                            ->disk('public')
                                            ->directory('pages')
                                            ->visibility('public')
                                            ->helperText('Optional image below the page title.'),
                                        'pages'
                                    ),
                                    TextInput::make('banner_description')
                                        ->label('Description')
                                        ->maxLength(255)
                                        ->placeholder('Hero image description'),
                                ]),

                            Section::make('SEO settings')
                                ->schema([
                                    TextInput::make('meta_title')
                                        ->label('SEO title')
                                        ->maxLength(255)
                                        ->placeholder('SEO title (optional)')
                                        ->helperText('Recommended: 50–60 characters.'),
                                    Textarea::make('meta_description')
                                        ->label('SEO description')
                                        ->rows(3)
                                        ->placeholder('SEO description (optional)')
                                        ->helperText('Recommended: 150–160 characters.'),
                                    TextInput::make('meta_keywords')
                                        ->label('SEO keywords')
                                        ->maxLength(255)
                                        ->placeholder('SEO keywords (optional)'),
                                ]),

                            Section::make('Status')
                                ->schema([
                                    Select::make('is_active')
                                        ->label('Page status')
                                        ->options([
                                            1 => 'Published',
                                            0 => 'Draft',
                                        ])
                                        ->default(1)
                                        ->required()
                                        ->native(false)
                                        ->dehydrateStateUsing(fn ($state) => (bool) (int) $state)
                                        ->formatStateUsing(fn ($state) => $state ? 1 : 0),
                                    TextInput::make('sort')
                                        ->label('Sort order')
                                        ->numeric()
                                        ->default(0),
                                ]),
                        ])
                            ->columns(1)
                            ->columnSpan(['default' => 1, 'lg' => 1]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')
                    ->searchable()
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => HomepageContent::pagePath($state)),
                TextColumn::make('template')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Page::TEMPLATES[$state] ?? (string) $state)
                    ->toggleable(),
                ToggleColumn::make('is_active')->label('Published'),
                TextColumn::make('created_at')->label('Created')->date()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Page $record): string => $record->publicUrl())
                    ->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->is_active),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Page $record): bool => ! in_array($record->template, ['contact', 'quote', 'trade'], true)
                        && ! in_array($record->slug, ['about', 'contact', 'quote', 'trade-accounts', 'privacy', 'terms', 'return-policy', 'career'], true)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function ($records): void {
                            $records
                                ->reject(fn (Page $page) => in_array($page->template, ['contact', 'quote', 'trade'], true)
                                    || in_array($page->slug, ['about', 'contact', 'quote', 'trade-accounts', 'privacy', 'terms', 'return-policy', 'career'], true))
                                ->each->delete();
                        }),
                ]),
            ]);
    }

    public static function canDelete($record): bool
    {
        if (! (auth()->user()?->canManageContent() ?? false)) {
            return false;
        }

        return ! in_array($record->template, ['contact', 'quote', 'trade'], true)
            && ! in_array($record->slug, ['about', 'contact', 'quote', 'trade-accounts', 'privacy', 'terms', 'return-policy', 'career'], true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
