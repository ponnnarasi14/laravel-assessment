<?php

namespace App\Imports;

use App\Jobs\GenerateImageVariantsJob;
use App\Models\Product;
use App\Models\Upload;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

class ProductImport implements ToCollection
{
    protected array $summary = [
        'total'     => 0,
        'imported'  => 0,
        'updated'   => 0,
        'invalid'   => 0,
        'duplicates'=> 0,
    ];

    public function collection(Collection $rows)
    {
        $header = $rows->shift();

        foreach ($rows as $row) {
            $this->summary['total']++;

            // Missing required columns
            if (!$row[0] || !$row[1] || !$row[2]) {
                $this->summary['invalid']++;
                continue;
            }

            [$sku, $name, $price, $imageName] = array_pad($row->toArray(), 4, null);

            $product = Product::where('sku', $sku)->first();

            if ($product) {
                $product->update(compact('name','price'));
                $this->summary['updated']++;
            } else {
                $product = Product::create(compact('sku','name','price'));
                $this->summary['imported']++;
            }

            // Link image if provided
            if ($imageName) {
                $upload = Upload::where('original_name', $imageName)
                    ->where('status', 'completed')
                    ->latest()
                    ->first();

                if ($upload) {
                    dispatch(new GenerateImageVariantsJob(
                        $upload,
                        $product->id,
                        true
                    ));
                }
            }
        }
    }

    public function getSummary(): array
    {
        return $this->summary;
    }
}