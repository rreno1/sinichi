<?php
namespace App\Services;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
class IdentityImageService {
    public function normalize(UploadedFile $file,string $field):string{
        $path=$file->getRealPath();
        $size=$path?@getimagesize($path):false;
        if(!$size||!in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true)||$size[0]<320||$size[1]<240||$size[0]>2048||$size[1]>2048||$size[0]*$size[1]>4194304){
            throw ValidationException::withMessages([$field=>['Capture a clear JPEG or PNG image within 2048 × 2048 pixels.']]);
        }
        if(!extension_loaded('gd'))abort(503,'Image processing unavailable.');
        $image=$size[2]===IMAGETYPE_JPEG?@imagecreatefromjpeg($path):@imagecreatefrompng($path);
        if(!$image)throw ValidationException::withMessages([$field=>['Image could not be decoded. Retake the photo.']]);
        // Re-encode to remove original metadata and appended payloads.
        $clean=imagecreatetruecolor($size[0],$size[1]);
        imagefill($clean,0,0,imagecolorallocate($clean,255,255,255));
        imagecopy($clean,$image,0,0,0,0,$size[0],$size[1]);
        ob_start();
        try{
            if(!imagejpeg($clean,null,85))abort(422,'Image encoding failed.');
            $bytes=ob_get_contents();
        }finally{ob_end_clean();}
        if(!$bytes||strlen($bytes)>2097152)throw ValidationException::withMessages([$field=>['Image exceeds the permitted size.']]);
        return base64_encode($bytes);
    }
}
