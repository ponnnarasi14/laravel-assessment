<?php

namespace App\Jobs;

use App\Models\Image;
use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class GenerateImageVariantsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected Upload $upload;
    protected int $productId;
    protected bool $makePrimary;

    /**
     * Create a new job instance.
     */
    public function __construct(Upload $upload, int $productId, bool $makePrimary = true)
    {
        $this->upload = $upload;
        $this->productId = $productId;
        $this->makePrimary = $makePrimary;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->upload->status !== 'completed') {
            return;
        }

        $sourcePath = storage_path("app/{$this->upload->path}");

        if (!file_exists($sourcePath)) {
            return;
        }

        $manager = ImageManager::gd();
        $image = $manager->read($sourcePath);

        $variants = [256, 512, 1024];

        // Ensure product image directory exists
        $baseDir = "images/products/{$this->productId}";
        Storage::makeDirectory($baseDir);

        // Idempotent primary replacement
        if ($this->makePrimary) {
            Image::where('product_id', $this->productId)
                ->update(['is_primary' => false]);
        }

        foreach ($variants as $size) {
            $resized = clone $image;

            $resized->scaleDown(width: $size);

            $filename = "{$baseDir}/{$size}.jpg";
            $fullPath = storage_path("app/{$filename}");

            $resized->toJpeg(85)->save($fullPath);

            Image::updateOrCreate(
                [
                    'product_id' => $this->productId,
                    'variant'    => $size,
                ],
                [
                    'upload_id' => $this->upload->id,
                    'path'      => $filename,
                    'width'     => $resized->width(),
                    'height'    => $resized->height(),
                    'is_primary'=> $this->makePrimary,
                ]
            );
        }
    }
}
