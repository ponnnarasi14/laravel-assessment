<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateImageVariantsJob;
use App\Models\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ChunkUploadController extends Controller
{
   public function uploadChunk(Request $request)
   {
        $dir = storage_path('chunks/'.$request->uuid);
        File::ensureDirectoryExists($dir);


        File::put("$dir/{$request->index}", $request->file('chunk')->get());


        return response()->json(['status'=>'chunk_saved']);
   }

   public function complete(Request $request)
   {
        $dir = storage_path('chunks/'.$request->uuid);
        $final = storage_path('uploads/'.$request->uuid.'.jpg');


        collect(File::files($dir))
        ->sortBy(fn ($f)=> (int)$f->getFilename())
        ->each(fn ($f)=> File::append($final, File::get($f)));


        if (hash_file('sha256',$final) !== $request->checksum) {
        abort(422,'Checksum mismatch');
        }


        $upload = Upload::updateOrCreate(
        ['uuid'=>$request->uuid],
        ['original_name'=>$request->name,'checksum'=>$request->checksum,'status'=>'completed']
        );


        dispatch(new GenerateImageVariantsJob($upload, $final));
        
   }
}
