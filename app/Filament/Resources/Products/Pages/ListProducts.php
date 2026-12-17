<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Support\ProductCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label('Download template')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->action(fn () => $this->downloadTemplate()),
            Action::make('import')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->steps([
                    Step::make('Upload')
                        ->description('Match products by SKU. Filled cells overwrite; empty cells stay unchanged.')
                        ->schema([
                            FileUpload::make('file')
                                ->label('CSV file')
                                ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel', '.csv'])
                                ->disk('local')
                                ->directory('imports')
                                ->required()
                                ->helperText('Unknown SKUs are created. Tags are created when needed. New brands and categories need your confirmation on the next step.'),
                        ]),
                    Step::make('New brands & categories')
                        ->description('Review anything that does not exist yet')
                        ->schema([
                            Placeholder::make('missing_summary')
                                ->label('Review')
                                ->content(fn (Get $get): HtmlString => $this->importMissingSummary($get('file'))),
                            Toggle::make('create_missing_brands_and_categories')
                                ->label('Yes, create these new brands and categories')
                                ->helperText('Leave this off to skip any row that needs a brand or category that does not exist yet.')
                                ->default(false)
                                ->visible(fn (Get $get): bool => $this->importHasMissingBrandsOrCategories($get('file'))),
                        ]),
                ])
                ->action(function (array $data): void {
                    $path = $data['file'] ?? null;
                    if (! is_string($path) || $path === '') {
                        Notification::make()->danger()->title('No file uploaded')->send();

                        return;
                    }
                    $full = Storage::disk('local')->path($path);
                    $uploaded = new UploadedFile($full, basename($path), null, null, true);
                    $createMissing = (bool) ($data['create_missing_brands_and_categories'] ?? false);
                    $result = ProductCsv::import($uploaded, $createMissing);
                    Storage::disk('local')->delete($path);

                    $body = "Updated {$result['updated']}, created {$result['created']}, skipped {$result['skipped']}.";
                    if ($result['errors'] !== []) {
                        $body .= ' '.implode(' ', array_slice($result['errors'], 0, 5));
                        if (count($result['errors']) > 5) {
                            $body .= ' (+'.(count($result['errors']) - 5).' more)';
                        }
                    }

                    Notification::make()
                        ->title('Import finished')
                        ->body($body)
                        ->success()
                        ->send();
                }),
            Action::make('export')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => $this->exportCsv()),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $withoutPhoto = fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('image')->orWhere('image', ''));

        return [
            'all' => Tab::make('All')
                ->badge(fn () => Product::count()),
            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(fn () => Product::where('is_active', true)->count()),
            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(fn () => Product::where('is_active', false)->count()),
            'no_photo' => Tab::make('Without photo')
                ->modifyQueryUsing($withoutPhoto)
                ->badge(fn () => $withoutPhoto(Product::query())->count()),
            'featured' => Tab::make('Featured')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_featured', true))
                ->badge(fn () => Product::where('is_featured', true)->count()),
        ];
    }

    protected function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach (ProductCsv::templateRows() as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'babji-products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * CSV of exactly what the list is showing (active tab, filters and search applied).
     * Streams straight from the database, so it needs no queue worker.
     */
    protected function exportCsv(): StreamedResponse
    {
        $query = $this->getFilteredSortedTableQuery()
            ->with(['brand', 'tags', 'categories.parent.parent']);

        $headers = ProductCsv::TEMPLATE_HEADERS;

        return response()->streamDownload(function () use ($query, $headers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            $query->reorder('id')->chunk(500, function ($products) use ($out) {
                foreach ($products as $product) {
                    fputcsv($out, ProductCsv::exportRow($product));
                }
            });
            fclose($out);
        }, 'babji-products-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function importUploadedFile(mixed $path): ?UploadedFile
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $full = Storage::disk('local')->path($path);
        if (! is_file($full)) {
            return null;
        }

        return new UploadedFile($full, basename($path), null, null, true);
    }

    /**
     * @return array{new_brands: list<string>, new_categories: list<string>}
     */
    protected function importMissingPreview(mixed $path): array
    {
        $file = $this->importUploadedFile($path);
        if ($file === null) {
            return ['new_brands' => [], 'new_categories' => []];
        }

        return ProductCsv::previewMissingBrandsAndCategories($file);
    }

    protected function importHasMissingBrandsOrCategories(mixed $path): bool
    {
        $preview = $this->importMissingPreview($path);

        return $preview['new_brands'] !== [] || $preview['new_categories'] !== [];
    }

    protected function importMissingSummary(mixed $path): HtmlString
    {
        if ($this->importUploadedFile($path) === null) {
            return new HtmlString('<p>Upload a CSV on the previous step first.</p>');
        }

        $preview = $this->importMissingPreview($path);
        if ($preview['new_brands'] === [] && $preview['new_categories'] === []) {
            return new HtmlString(
                '<p class="text-success-600">No new brands or categories — existing names will be reused.</p>'
            );
        }

        $html = '<p class="mb-2">This import would create:</p>';
        if ($preview['new_brands'] !== []) {
            $html .= '<p class="font-medium">New brands</p><ul class="mb-2 list-disc pl-5">';
            foreach ($preview['new_brands'] as $brand) {
                $html .= '<li>'.e($brand).'</li>';
            }
            $html .= '</ul>';
        }
        if ($preview['new_categories'] !== []) {
            $html .= '<p class="font-medium">New categories</p><ul class="mb-2 list-disc pl-5">';
            foreach ($preview['new_categories'] as $category) {
                $html .= '<li>'.e($category).'</li>';
            }
            $html .= '</ul>';
        }
        $html .= '<p class="text-sm text-gray-500">Turn on the switch below only if you want these created. Otherwise those rows will be skipped.</p>';

        return new HtmlString($html);
    }
}
