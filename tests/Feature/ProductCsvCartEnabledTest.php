<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\ProductCsv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductCsvCartEnabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_and_export_round_trip_cart_enabled(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'babji-cart-csv-');
        $handle = fopen($path, 'w');
        fputcsv($handle, ProductCsv::TEMPLATE_HEADERS);
        $row = array_fill(0, count(ProductCsv::TEMPLATE_HEADERS), '');
        $map = array_flip(ProductCsv::TEMPLATE_HEADERS);
        $row[$map['sku']] = 'CART-CSV-1';
        $row[$map['name']] = 'CSV Cart Product';
        $row[$map['price']] = '10.00';
        $row[$map['show_price']] = 'Yes';
        $row[$map['is_active']] = 'Yes';
        $row[$map['cart_enabled']] = 'Yes';
        $row[$map['mood']] = 'sell';
        fputcsv($handle, $row);
        fclose($handle);

        $result = ProductCsv::import(new UploadedFile($path, 'products.csv', 'text/csv', null, true));
        $this->assertSame(1, $result['created']);
        $this->assertSame([], $result['errors']);

        $product = Product::query()->where('sku', 'CART-CSV-1')->first();
        $this->assertNotNull($product);
        $this->assertTrue($product->cart_enabled);

        $exported = ProductCsv::exportRow($product->load(['brand', 'categories', 'tags']));
        $this->assertSame('Yes', $exported[$map['cart_enabled']]);

        @unlink($path);
    }
}
