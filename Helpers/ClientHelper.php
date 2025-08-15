<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;
use App\Models\User;

class ClientHelper
{
    static function client_edit_img($image)
    {

        $login_id = auth()->guard('member')->id();
        $random = rand(10000, 100000);
        $image_parts = explode(";base64,", $image);
        $image_type_aux = explode("image/", $image_parts[0]);
        $image_type = $image_type_aux[1];
        $image_base64 = base64_decode($image_parts[1]);
        $imageName = $random . '.png';
        // $imageFullPath = asset('public/'.$login_id.'/'. $imageName);
        Storage::disk('public')->put('client-images/' . $login_id . '/' . $imageName, $image_base64);
        // file_put_contents($imageFullPath, $image_base64);
        return $imageName;
    }

    static function adminData()
    {

        $adminData = User::first();
        return $adminData->email;
    }
}
