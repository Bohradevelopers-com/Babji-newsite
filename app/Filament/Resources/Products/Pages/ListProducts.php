<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

    /**
     * CSV of exactly what the list is showing (active tab, filters and search applied).
     * Streams straight from the database, so it needs no queue worker.
     */
    protected function exportCsv(): StreamedResponse
    {
        $query = $this->getFilteredSortedTableQuery()
            ->with(['brand', 'tags', 'categories.parent.parent']);

        $headers = ['SKU', 'Name', 'Brand', 'Category', 'Current price (AED)', 'Previous price (AED)', 'Segment 1 price',
                        'Segment 2 price', 'Segment 3 price', 'Show current price', 'Show previous price', 'Show segment 1 price',
            'Show segment 2 price', 'Show segment 3 price', 'Stock', 'Unit', 'Views', 'Active', 'Featured', 'New arrival', 'Special offer',
            'Stock clearance', 'Mood', 'Tags', 'Specifications', 'Meta title', 'Meta keywords', 'Meta description', 'Has photo'];
        $yn = fn ($v) => $v ? 'Yes' : 'No';

        return response()->streamDownload(function () use ($query, $headers, $yn) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads it correctly
            fputcsv($out, $headers);
            $query->reorder('id')->chunk(500, function ($products) use ($out, $yn) {
                foreach ($products as $p) {
                    fputcsv($out, [
                        $p->sku, $p->name, $p->brand?->name, $p->category_path, $p->price, $p->old_price,
                        $p->price_segment_1, $p->price_segment_2, $p->price_segment_3,
                        $yn($p->show_price), $yn($p->show_old_price), $yn($p->show_price_segment_1),
                        $yn($p->show_price_segment_2), $yn($p->show_price_segment_3), $p->stock_qty, $p->unit, $p->views,
                        $yn($p->is_active), $yn($p->is_featured), $yn($p->is_new_arrival), $yn($p->is_special_offer),
                        $yn($p->is_stock_clearance), Product::MOODS[$p->mood] ?? $p->mood, $p->tags->pluck('name')->implode(', '),
                        implode(' | ', $p->specifications ?? []), $p->seo_title, $p->meta_keywords, $p->seo_description,
                        $yn($p->image),
                    ]);
                }
            });
            fclose($out);
        }, 'babji-products-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}


