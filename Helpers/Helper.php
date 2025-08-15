<?php

namespace App\Helpers;

use Intervention\Image\ImageManagerStatic as Image;
use File;

class Helper
{

    public static function image_edit($file, $rotate)
    {
        $extension = $file->getClientOriginalExtension();
        // Create a unique filename for the converted JPEG image
        $filename = rand(10000, 100000) . "1" . "." . 'jpg';
        // Determine the appropriate function to create an image resource based on the original file extension

        switch ($extension) {
            case 'png':
                $img = imagecreatefrompng($file->getRealPath());
                $rotatedImg = imagerotate($img, $rotate, 0);
                break;
            case 'gif':
                $img = imagecreatefromgif($file->getRealPath());
                $rotatedImg = imagerotate($img, $rotate, 0);
                break;
            case 'jpeg' || 'jpg':
                $img = imagecreatefromjpeg($file->getRealPath());
                $rotatedImg = imagerotate($img, $rotate, 0);
                break;
                // Add more cases for other image types as needed
            default:
                return response()->json(['error' => 'Unsupported image type'], 400);
        }


        imagejpeg($rotatedImg, base_path('public/aphrodite_images/' . $filename), 90); // 90 is the JPEG quality
        return $filename;
    }

    public static function ProviderImageEdit($file, $rotate)
    {
        $extension = $file->getClientOriginalExtension();
        // Create a unique filename for the converted JPEG image
        $filename = rand(10000, 100000) . "1" . "." . 'jpg';
        // Determine the appropriate function to create an image resource based on the original file extension
        switch ($extension) {
            case 'png':
                $img = imagecreatefrompng($file->getRealPath());
                $rotatedImg = imagerotate($img, $rotate, 0);
                break;
            case 'gif':
                $img = imagecreatefromgif($file->getRealPath());
                $rotatedImg = imagerotate($img, $rotate, 0);
                break;
            case 'jpeg' || 'jpg':
                $img = imagecreatefromjpeg($file->getRealPath());
                $rotatedImg = imagerotate($img, $rotate, 0);
                break;
                // Add more cases for other image types as needed
            default:
                return response()->json(['error' => 'Unsupported image type'], 400);
        }
// dd('helper');
        imagejpeg($rotatedImg, base_path('public/aphrodite_images/' . $filename), 90); // 90 is the JPEG quality
        return $filename;
    }
}
