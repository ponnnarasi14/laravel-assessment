<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class ChunkedUploadController extends Controller
{
    /**
     * Step 1: Initialize upload session
     */
    public function init(Request $request)
    {
        $request->validate([
            'original_name' => 'required|string',
            'mime_type'     => 'required|string',
            'size'          => 'required|integer',
            'checksum'      => 'required|string|size:64',
            'total_chunks'  => 'required|integer|min:1',
        ]);

        $upload = Upload::create([
            'uuid'           => (string) Str::uuid(),
            'original_name'  => $request->original_name,
            'mime_type'      => $request->mime_type,
            'size'           => $request->size,
            'checksum'       => $request->checksum,
            'total_chunks'   => $request->total_chunks,
            'uploaded_chunks'=> 0,
            'status'         => 'uploading',
        ]);

        return response()->json([
            'upload_id' => $upload->uuid,
        ]);
    }

    /**
     * Step 2: Upload a chunk
     */
    public function uploadChunk(Request $request)
    {
        $request->validate([
            'upload_id'   => 'required|uuid',
            'chunk_index' => 'required|integer|min:1',
            'chunk'       => 'required|file',
        ]);

        $upload = Upload::where('uuid', $request->upload_id)->lockForUpdate()->firstOrFail();

        if ($upload->status === 'completed') {
            return response()->json(['message' => 'Upload already completed'], 200);
        }

        return DB::transaction(function () use ($request) {

            $upload = Upload::where('uuid', $request->upload_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($upload->status === 'completed') {
                return response()->json(['message' => 'Upload already completed'], 200);
            }

            $chunkDir = "uploads/chunks/{$upload->uuid}";
            $chunkPath = "{$chunkDir}/chunk_{$request->chunk_index}";

            if (!Storage::exists($chunkPath)) {
                Storage::put($chunkPath, file_get_contents($request->file('chunk')));
                $upload->increment('uploaded_chunks');
            }

            if ($upload->uploaded_chunks === $upload->total_chunks) {
                $this->mergeAndValidate($upload);
            }

            return response()->json([
                'status' => $upload->status,
                'uploaded_chunks' => $upload->uploaded_chunks,
                'total_chunks' => $upload->total_chunks,
            ]);
        });
    }

    protected function mergeAndValidate(Upload $upload): void
    {
        if ($upload->status === 'completed') {
            return;
        }
        
        $chunkDir = "uploads/chunks/{$upload->uuid}";
        $finalDir = "uploads/completed";
        $finalPath = "{$finalDir}/{$upload->uuid}";

        Storage::makeDirectory($finalDir);

        $finalFullPath = storage_path("app/{$finalPath}");
        $output = fopen($finalFullPath, 'wb');

        for ($i = 1; $i <= $upload->total_chunks; $i++) {
            $chunkPath = "{$chunkDir}/chunk_{$i}";

            if (!Storage::exists($chunkPath)) {
                $upload->update(['status' => 'failed']);
                fclose($output);
                return;
            }

            fwrite(
                $output,
                Storage::get($chunkPath)
            );
        }

        fclose($output);

        // Calculate checksum
        $actualChecksum = hash_file('sha256', $finalFullPath);

        if ($actualChecksum !== $upload->checksum) {
            $upload->update(['status' => 'failed']);
            Storage::delete($finalPath);
            return;
        }

        // Success
        $upload->update([
            'status' => 'completed',
            'path'   => $finalPath,
        ]);
    }
}
