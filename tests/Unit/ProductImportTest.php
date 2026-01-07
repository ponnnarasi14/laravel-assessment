<?php

namespace Tests\Unit;

use App\Imports\ProductImport;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Product;
use App\Services\ProductCsvImportService;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic unit test example.
     */
    public function test_upsert_by_sku()
    {
        Product::create(['sku'=>'SKU1','name'=>'Old','price'=>10]);
        
        $summary = app(ProductCsvImportService::class)
        ->import(base_path('tests/files/products.csv'));


       $this->assertEquals(2, $summary['updated']);
       $this->assertEquals(1, $summary['imported']);
    }

    // public function test_product_upsert_by_sku()
    // {
    //     Product::create([
    //         'sku' => 'SKU001',
    //         'name' => 'Old Name',
    //         'price' => 100,
    //     ]);

    //     $import = new ProductImport();

    //     $import->collection(collect([
    //         ['sku','name','price'],
    //         ['SKU001','New Name',200],
    //     ]));

    //     $this->assertDatabaseHas('products', [
    //         'sku' => 'SKU001',
    //         'name' => 'New Name',
    //         'price' => 200,
    //     ]);
    // }
}
