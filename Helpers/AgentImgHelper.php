<?php
namespace App\Helpers;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Session;

class AgentImgHelper
{
    static function agent_A_edit_img($image)
    {

        $login_id = auth()->guard('agent')->id();
        // dd($login_id);
        $random = rand(10000, 100000);
        $image_parts = explode(";base64,", $image);
        $image_type_aux = explode("image/", $image_parts[0]);
        $image_type = $image_type_aux[1];
        $image_base64 = base64_decode($image_parts[1]);
        $imageName = $random . '.png';
        // $imageFullPath = asset('public/'.$login_id.'/'. $imageName);
        Storage::disk('public')->put('agent_images/' . $imageName, $image_base64);
        // file_put_contents($imageFullPath, $image_base64);
        return $imageName;
    }
}