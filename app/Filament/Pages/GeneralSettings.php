<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasBackHeaderAction;
use App\Models\SiteSetting;
use App\Support\MailerLite;
use App\Support\SiteContent;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Site-wide contact / WhatsApp / page-copy settings (site_settings key "general").
 */
class GeneralSettings extends Page
{
    use HasBackHeaderAction;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    protected static ?string $slug = 'site-settings';

    protected static ?int $navigationSort = 0;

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
        $this->form->fill(SiteContent::build());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('General')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Contact & WhatsApp')->schema([
                            Section::make('Company & enquire')->columns(2)->schema([
                                TextInput::make('company_name')->label('Company name')->required(),
                                TextInput::make('whatsapp_number')->label('WhatsApp number')->required()
                                    ->helperText('Digits only, with country code (e.g. 971506534592).'),
                                TextInput::make('whatsapp_label')->label('WhatsApp button label')->required(),
                                TextInput::make('enquire_email')->label('Enquire email')->email()->required(),
                                TextInput::make('enquire_email_label')->label('Enquire email label')->required(),
                                Toggle::make('show_floating_whatsapp')->label('Show floating WhatsApp button')->inline(false),
                            ]),
                        ]),
                        Tab::make('Cart & checkout')->schema([
                            Section::make('Enable cart')->columns(2)->schema([
                                Toggle::make('cart_enabled')
                                    ->label('Enable Add to Cart / checkout site-wide')
                                    ->helperText('When off, the header cart icon and Add to Cart buttons are hidden site-wide. Turning a product’s “Allow cart” off only affects that product.')
                                    ->default(false)
                                    ->inline(false),
                                Toggle::make('cod_enabled')
                                    ->label('Cash on delivery (COD)')
                                    ->inline(false),
                                Toggle::make('bank_transfer_enabled')
                                    ->label('Bank transfer')
                                    ->helperText('Only offered at checkout when at least one Payment bank is Active. Manage banks under Content → Payment banks.')
                                    ->inline(false),
                                Textarea::make('bank_transfer_disclaimer')
                                    ->label('Bank transfer disclaimer')
                                    ->rows(3)
                                    ->helperText('Shown at checkout when bank transfer is selected (e.g. email the receipt).')
                                    ->columnSpanFull(),
                                TextInput::make('checkout_success')
                                    ->label('Checkout success message')
                                    ->columnSpanFull(),
                                TextInput::make('vat_percent')
                                    ->label('VAT %')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->helperText('Shown on cart and checkout. Use 0 to hide VAT.'),
                                TextInput::make('delivery_fee')
                                    ->label('Delivery fee (AED)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Flat delivery fee. Use 0 for free delivery.'),
                                TextInput::make('delivery_free_above')
                                    ->label('Free delivery above (AED)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->helperText('Optional: waive delivery when subtotal reaches this amount. 0 = never waive.'),
                            ]),
                            static::pageCopySection('cart', 'Cart page', withEmpty: true),
                            static::pageCopySection('checkout', 'Checkout page'),
                        ]),
                        Tab::make('Page copy')->schema([
                            static::pageCopySection('contact', 'Contact page', withSuccess: true),
                            static::pageCopySection('quote', 'Quote page', withSuccess: true),
                            static::pageCopySection('trade', 'Trade accounts page', withSuccess: true),
                            static::pageCopySection('catalogue_request', 'Catalogue request', withSuccess: true),
                            static::pageCopySection('login', 'Login page'),
                            static::pageCopySection('wishlist', 'Wishlist page', withEmpty: true),
                        ]),
                        Tab::make('MailerLite')->schema([
                            Section::make('Form subscribers')->schema([
                                Placeholder::make('mailerlite_status')
                                    ->label('Status')
                                    ->content(fn (): HtmlString => new HtmlString(
                                        MailerLite::enabled()
                                            ? '<span class="text-success-600 font-medium">Connected</span> — contact, quote, trade, catalogue and newsletter submissions are synced to MailerLite.'
                                            : '<span class="text-danger-600 font-medium">Not configured</span> — set <code>MAILERLITE_API_KEY</code> in <code>.env</code> to sync form emails.'
                                    )),
                                Placeholder::make('mailerlite_driver')
                                    ->label('API')
                                    ->content(fn (): string => MailerLite::enabled()
                                        ? strtoupper((string) config('services.mailerlite.driver', 'classic')).' · key ending …'.substr((string) config('services.mailerlite.key'), -4)
                                        : '—'),
                                Placeholder::make('mailerlite_help')
                                    ->label('Optional groups')
                                    ->content('Set MAILERLITE_GROUP_NEWSLETTER / CONTACT / QUOTE / TRADE / CATALOGUE in .env to route each form into a MailerLite group. Leave blank to add subscribers to the main list.'),
                            ]),
                        ]),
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
                        Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $data = array_replace_recursive(SiteContent::build(), $state);

        // Filament toggles must land as real booleans in JSON (not omitted / stringy).
        foreach (['cart_enabled', 'cod_enabled', 'bank_transfer_enabled', 'show_floating_whatsapp'] as $toggle) {
            $data[$toggle] = filter_var($state[$toggle] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        SiteSetting::updateOrCreate(['key' => SiteContent::KEY], ['value' => $data]);
        SiteContent::flush();

        Notification::make()->success()->title('Site settings saved')->send();
    }

    protected static function pageCopySection(
        string $key,
        string $title,
        bool $withSuccess = false,
        bool $withEmpty = false,
    ): Section {
        $fields = [
            TextInput::make("{$key}.eyebrow")->label('Eyebrow'),
            TextInput::make("{$key}.heading")->label('Heading')->required(),
            Textarea::make("{$key}.intro")->label('Intro')->rows(3)->columnSpanFull(),
        ];

        if ($withSuccess) {
            $fields[] = TextInput::make("{$key}.success")->label('Success message')->columnSpanFull();
        }

        if ($withEmpty) {
            $fields[] = Textarea::make("{$key}.empty")->label('Empty state text')->rows(2)->columnSpanFull();
        }

        return Section::make($title)->columns(2)->schema($fields);
    }
}
