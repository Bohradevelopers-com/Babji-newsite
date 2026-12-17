<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Models\SiteSetting;
use App\Rules\SafeHttpUrl;
use App\Support\HomepageContent;
use App\Support\MediaLibrary;
use App\Support\RegistersMediaUploads;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Admin page for every piece of homepage copy and imagery (stored in site_settings).
 * Single scrolling form of sections (no tabs), same pattern as Pages.
 */
class HomepageSettings extends Page
{
    use HasBackHeaderAction;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Homepage';

    protected static ?string $title = 'Homepage content';

    protected static ?string $slug = 'homepage';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageContent() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return $this->withBackHeaderAction();
    }

    public ?array $data = [];

    public function mount(): void
    {
        $content = HomepageContent::build();
        unset($content['testimonials']['items'], $content['nav']);

        // Bundled public/images/* paths are not on the public disk — copy so FileUpload can preview them.
        foreach ([
            ['hero', 'image'],
            ['header', 'logo'],
            ['supply', 'image'],
            ['footer', 'logo'],
        ] as [$section, $field]) {
            if (! empty($content[$section][$field])) {
                $content[$section][$field] = static::ensureDiskImage((string) $content[$section][$field], 'homepage');
            }
        }

        $this->form->fill($content);
    }

    /**
     * Move a public/images/* asset onto the public disk so Filament FileUpload can show it.
     */
    protected static function ensureDiskImage(string $path, string $directory): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (! str_starts_with($path, 'images/')) {
            return $path;
        }

        $source = public_path($path);
        if (! is_file($source)) {
            return $path;
        }

        $destRel = $directory.'/'.basename($path);
        $destAbs = storage_path('app/public/'.$destRel);
        if (! is_file($destAbs)) {
            if (! is_dir(dirname($destAbs))) {
                mkdir(dirname($destAbs), 0755, true);
            }
            copy($source, $destAbs);
        }

        MediaLibrary::register($destRel, 'public', MediaLibrary::guessCollection($directory));

        return $destRel;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Top bar')
                    ->description('Phone, email and social links in the green bar above the header.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('topbar.phone')->label('Phone')->required(),
                        TextInput::make('topbar.email')->label('Email')->email()->required(),
                        Repeater::make('topbar.social')->label('Social links')->columnSpanFull()->columns(3)
                            ->reorderable()->collapsible()->itemLabel(fn (array $state) => $state['name'] ?? null)
                            ->helperText('Facebook, Instagram, LinkedIn, YouTube, etc.')
                            ->schema([
                                TextInput::make('name')->required(),
                                TextInput::make('url')->label('URL')->required()->rule(new SafeHttpUrl),
                                static::icon('icon'),
                            ]),
                    ]),

                Section::make('Header')
                    ->columns(2)
                    ->schema([
                        static::image('header.logo', 'Logo', 'homepage'),
                        TextInput::make('header.search_placeholder')->label('Search placeholder'),
                        TextInput::make('header.quote_text')->label('Quote button text')->required(),
                        TextInput::make('header.quote_url')->label('Quote button link')->required()->rule(new SafeHttpUrl),
                        TextInput::make('header.login_text')->label('Login button text')->placeholder('Login'),
                        TextInput::make('header.login_url')->label('Login button link')->placeholder('/login')->rule(new SafeHttpUrl),
                        Toggle::make('header.login_enabled')->label('Show Login button')->inline(false),
                    ]),

                Section::make('Hero')
                    ->columns(2)
                    ->schema([
                        TextInput::make('hero.title')->label('Title')->required()->columnSpanFull(),
                        Textarea::make('hero.subtitle')->label('Subtitle')->rows(3)->columnSpanFull(),
                        static::image('hero.image', 'Hero image', 'homepage')->columnSpanFull(),
                        TextInput::make('hero.button_text')->label('Button text')->required(),
                        TextInput::make('hero.button_url')->label('Button link')->required()->rule(new SafeHttpUrl),
                    ]),

                Section::make('Feature cards')
                    ->description('Four cards under the hero. Icons are Font Awesome icons, tinted green on the site.')
                    ->schema([
                        static::fixedRepeater('features', 4)->columns(4)
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)
                            ->schema([
                                static::icon('icon'),
                                TextInput::make('title')->required(),
                                TextInput::make('caption'),
                                Toggle::make('bold')->label('Bold title')->inline(false),
                            ]),
                    ]),

                static::headingSection('featured', 'Featured products', 'Shows products marked Featured (Products table), topped up with in-stock products.'),
                static::headingSection('brands', 'Brands', 'Brand tiles show brands marked Featured in the Brands table, ordered by Sort (first 10).', false),
                static::headingSection('bestseller', 'Best Seller'),

                Section::make('Products page (/products)')
                    ->description('Categories and brands in the filters come from the Categories and Brands tables (Show in menu / Active switches).')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextInput::make('catalogue.eyebrow')->label('Eyebrow'),
                        TextInput::make('catalogue.heading')->label('Heading (used when no filter is applied)')->required(),
                        TextInput::make('catalogue.categories_title')->label('Categories filter title')->required(),
                        TextInput::make('catalogue.brands_title')->label('Brands filter title')->required(),
                        TextInput::make('catalogue.filters_label')->label('Mobile "Filters" button')->required(),
                        TextInput::make('catalogue.empty_title')->label('No results title')->required(),
                        Textarea::make('catalogue.empty_text')->label('No results text')->rows(3)->columnSpanFull(),
                    ]),

                Section::make('Brands page (/brands)')
                    ->description('The brands listed are the active ones in the Brands table (logo, name, sort order).')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextInput::make('brands_page.eyebrow')->label('Eyebrow'),
                        TextInput::make('brands_page.heading')->label('Heading')->required(),
                        TextInput::make('brands_page.button_text')->label('Card button text')->required(),
                        TextInput::make('brands_page.subtitle')->label('Subtitle'),
                        Textarea::make('brands_page.empty_text')->label('Text when there are no brands')->rows(3)->columnSpanFull(),
                    ]),

                Section::make('Supply section')
                    ->columns(2)
                    ->schema([
                        TextInput::make('supply.eyebrow')->label('Eyebrow'),
                        TextInput::make('supply.heading')->label('Heading')->required(),
                        Textarea::make('supply.text')->label('Text')->rows(4)->columnSpanFull(),
                        static::image('supply.image', 'Photo', 'homepage')->columnSpanFull(),
                        static::fixedRepeater('supply.tiles', 4)->label('Tiles')->columnSpanFull()->columns(3)
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)
                            ->schema([
                                static::icon('icon'),
                                TextInput::make('title')->required(),
                                Textarea::make('caption')->rows(2),
                            ]),
                    ]),

                Section::make('How ordering works')
                    ->columns(2)
                    ->schema([
                        TextInput::make('ordering.eyebrow')->label('Eyebrow'),
                        TextInput::make('ordering.heading')->label('Heading')->required(),
                        static::fixedRepeater('ordering.steps', 4)->label('Steps')->columnSpanFull()->columns(2)
                            ->itemLabel(fn (array $state) => $state['title'] ?? null)
                            ->schema([
                                TextInput::make('title')->required(),
                                TextInput::make('caption'),
                            ]),
                    ]),

                Section::make('Testimonials')
                    ->description('The cards themselves are managed under Content → Testimonials.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('testimonials.eyebrow')->label('Eyebrow'),
                        TextInput::make('testimonials.heading')->label('Heading')->required(),
                    ]),

                Section::make('Newsletter')
                    ->columns(2)
                    ->schema([
                        TextInput::make('newsletter.eyebrow')->label('Eyebrow'),
                        TextInput::make('newsletter.heading')->label('Heading')->required(),
                        TextInput::make('newsletter.placeholder')->label('Email placeholder'),
                        TextInput::make('newsletter.button_text')->label('Button text')->required(),
                        TextInput::make('newsletter.success')->label('Success message')->columnSpanFull(),
                    ]),

                Section::make('Footer')
                    ->columns(2)
                    ->schema([
                        static::image('footer.logo', 'Logo (single-colour shape, shown white)', 'homepage'),
                        Textarea::make('footer.blurb')->label('Blurb')->rows(4)
                            ->helperText('Footer link columns are managed under Content → Menus → Footer Menu (parents = column titles, children = links).'),
                        TextInput::make('footer.contact_title')->label('Contact column title'),
                        TextInput::make('footer.email')->label('Email')->email(),
                        TextInput::make('footer.phone')->label('Phone'),
                        Textarea::make('footer.address')->label('Address')->rows(2),
                        TextInput::make('footer.address_url')->label('Address link (Google Maps etc.)')->rule(new SafeHttpUrl)->columnSpanFull()
                            ->helperText('Optional. When set, the address becomes a clickable link.'),
                        TextInput::make('footer.copyright')->label('Copyright line')->columnSpanFull(),
                        TextInput::make('footer.credit_label')->label('Credit text (e.g. Site by: Bohradevelopers)'),
                        TextInput::make('footer.credit_url')->label('Credit link')->rule(new SafeHttpUrl)
                            ->helperText('Optional link for the credit text.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save homepage')->submit('save')->keyBindings(['mod+s']),
                        Action::make('view')->label('View homepage')->color('gray')->url(url('/'), shouldOpenInNewTab: true),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (HomepageContent::SECTIONS as $key) {
            if (! array_key_exists($key, $state)) {
                continue;
            }
            $value = static::normalize($state[$key]);
            if ($key === 'testimonials') {
                unset($value['items']);
            }
            // Navigation is edited on the Menus sidebar page.
            if ($key === 'nav') {
                continue;
            }
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        HomepageContent::flush();

        Notification::make()->success()->title('Homepage saved')->send();
    }

    /** Repeaters key their items by UUID; store plain lists. */
    protected static function normalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        $value = array_map(fn ($v) => static::normalize($v), $value);
        $keys = array_keys($value);
        if ($keys !== [] && collect($keys)->every(fn ($k) => is_string($k) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-/i', $k))) {
            return array_values($value);
        }

        return $value;
    }

    protected static function image(string $name, string $label, string $directory): FileUpload
    {
        return RegistersMediaUploads::watch(
            FileUpload::make($name)
                ->label($label)
                ->disk('public')
                ->directory($directory)
                ->visibility('public')
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                ->maxSize(5120)
                ->imagePreviewHeight('100')
                ->required(),
            MediaLibrary::guessCollection($directory)
        );
    }

    /** Font Awesome class name with a live preview of the icon. */
    protected static function icon(string $name): TextInput
    {
        return TextInput::make($name)
            ->label('Font Awesome icon')
            ->placeholder('fa-solid fa-truck')
            ->maxLength(80)
            ->regex('/^\s*(fa-(solid|regular|brands)\s+)?fa-[a-z0-9-]+(\s+fa-[a-z0-9-]+)*\s*$/i')
            ->validationMessages(['regex' => 'Enter a Font Awesome class, e.g. fa-solid fa-truck.'])
            ->helperText(new HtmlString('Class from <a href="https://fontawesome.com/search?ic=free" target="_blank" rel="noopener" class="underline">fontawesome.com/search (free icons)</a>, e.g. <code>fa-solid fa-truck</code>. Leave empty for the default icon.'))
            ->live(onBlur: true)
            ->suffix(function (Get $get) use ($name) {
                $class = HomepageContent::iconClass($get($name));
                if ($class === '') {
                    $class = 'fa-regular fa-circle-question';
                }

                return new HtmlString('<i class="'.e($class).'" style="font-size:20px;line-height:1" aria-hidden="true"></i>');
            }, isInline: true);
    }

    protected static function fixedRepeater(string $name, int $count): Repeater
    {
        return Repeater::make($name)
            ->minItems($count)
            ->maxItems($count)
            ->addable(false)
            ->deletable(false)
            ->reorderable()
            ->collapsible();
    }

    protected static function headingSection(string $key, string $title, ?string $description = null, bool $subtitle = true): Section
    {
        return Section::make($title)->description($description)->columns(2)->schema(array_filter([
            TextInput::make("$key.eyebrow")->label('Eyebrow'),
            TextInput::make("$key.heading")->label('Heading')->required(),
            $subtitle ? Textarea::make("$key.subtitle")->label('Subtitle')->rows(2)->columnSpanFull() : null,
        ]));
    }
}
