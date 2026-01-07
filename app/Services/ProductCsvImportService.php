<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;


class ProductCsvImportService
{
    public function import(string $path): array
    {
        if (!is_readable($path)) {
            throw new \RuntimeException("CSV file not readable: {$path}");
        }

        $summary = [
            'total' => 0,
            'imported' => 0,
            'updated' => 0,
            'invalid' => 0,
            'duplicates' => 0,
        ];

        $seenSkus = [];

        LazyCollection::make(function () use ($path) {
            $handle = fopen($path, 'r');
            fgetcsv($handle); // header

            while (($row = fgetcsv($handle)) !== false) {
                yield $row;
            }

            fclose($handle);
        })
        ->chunk(1000)
        ->each(function ($rows) use (&$summary, &$seenSkus) {
            DB::transaction(function () use ($rows, &$summary, &$seenSkus) {
                foreach ($rows as $row) {
                    $summary['total']++;

                    if (count($row) < 3) {
                        $summary['invalid']++;
                        continue;
                    }

                    [$sku, $name, $price] = array_map('trim', $row);
                    $price = (float) $price;

                    if (isset($seenSkus[$sku])) {
                        $summary['duplicates']++;
                    } else {
                        $seenSkus[$sku] = true;
                    }

                    $product = Product::where('sku', $sku)
                        ->lockForUpdate()
                        ->first();

                    if ($product) {
                        $product->update(compact('name', 'price'));
                        $summary['updated']++;
                    } else {
                        Product::create(compact('sku', 'name', 'price'));
                        $summary['imported']++;
                    }
                }
            });
        });

        return $summary;
    }
}
