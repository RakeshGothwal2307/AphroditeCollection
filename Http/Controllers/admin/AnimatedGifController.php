<?php

namespace App\Http\Controllers\admin;

use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{AnimatedGif,Upgrade_Pricing,Agent};
use App\Models\Provider;
use Illuminate\Support\Facades\DB;
use App\Mail\Admin;
use Imagick;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class AnimatedGifController extends Controller
{
    public function admin_animated_gif_approvel()
    {
        $data = DB::table('gifimages')
            ->join('providers', 'gifimages.provider_id', '=', 'providers.id')
            ->select('gifimages.*', 'providers.fname')->where(['gifimages.status' => 2])->get();
            $data1 = DB::table('gifimages')
            ->join('agency_registration', 'gifimages.agent_id', '=', 'agency_registration.id')
            ->select('gifimages.*', 'agency_registration.agency_name')->where(['gifimages.status' => 2])->get();
        return view('admin.animated_gif.animated_gif', compact('data','data1'));
    }

    public function admin_animated_yes_no(Request $request)
    {
        // dd($request->all());
        $status = $request->status;
        $file1_status = $request->dataId;
        $dataLogin = $request->dataLogin;

        if ($file1_status == 'status1') {
            $update = AnimatedGif::where(['id' => $dataLogin])->update(['file1_status' => $status]);
        }
        if ($file1_status == 'status2') {
            $update = AnimatedGif::where(['id' => $dataLogin])->update(['file2_status' => $status]);
        }
        if ($file1_status == 'status3') {
            $update = AnimatedGif::where(['id' => $dataLogin])->update(['file3_status' => $status]);
        }
        if ($file1_status == 'status4') {
            $update = AnimatedGif::where(['id' => $dataLogin])->update(['file4_status' => $status]);
        }
    }

    public function admin_gif_image_approvel(Request $request)
    {
        // dd($request->all());
        $id = $request->id;
        $status = $request->status;
        $data = AnimatedGif::find($id);
        $upgrade = Upgrade_Pricing::where(['city' => $data->city])->first();
        if ($upgrade != null) {
            $price = Upgrade_Pricing::where(['city' => $data->city])->first();
        } else {
            $price = DB::table('other_upgrades_pricing')->first();
        }
        $update = AnimatedGif::where(['id' => $id])->update(['status' => $status,'last_approval_date'=>Carbon::now(),'renew_date'=>Carbon::now()]);
        
        if ($request->type=='provider') {
        $providers = Provider::find($data->provider_id);
        // dd($providers->email);
        $p_mail = $providers->email;

        $data_arr = ['p_id' => $data->provider_id, 'price' => $price->animated_gif_cost, 'listing' => $providers->listing];
        Mail::send(['text' => 'animated-gif-approved'], $data_arr, function ($message) use ($providers) {
            $message->to($providers->email)->subject('Animated Gif Approved');
            $message->from('admin@gmail.com', "Aphrodite Collection");
        });
        // dd('ok');

        if ($update == 1) {
            $delay = 100;
            $height = 600;
            $width = 470;
            $animation = new Imagick();
            $animation->setFormat('gif');
            if ($data->file1_status == 1) {
                $image1Path = public_path('storage/aphrodite_images/'.$data->provider_id.'/animated_gif/' . $data->file1);
                // dd($image1Path);
                $image1 = new Imagick($image1Path);
                $image1->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image1);
                $animation->setImageDelay($delay);
                $image1->destroy();
            }
            if ($data->file2_status == 1) {
                $image2Path = public_path('storage/aphrodite_images/'.$data->provider_id.'/animated_gif/' . $data->file2);
                $image2 = new Imagick($image2Path);
                $image2->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image2);
                $animation->setImageDelay($delay);
                $image2->destroy();
            }
            if ($data->file3_status == 1) {
                $image3Path = public_path('storage/aphrodite_images/'.$data->provider_id.'/animated_gif/' . $data->file3);
                $image3 = new Imagick($image3Path);
                $image3->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image3);
                $animation->setImageDelay($delay);
                $image3->destroy();
            }
            if ($data->file4_status == 1) {
                $image4Path = public_path('storage/aphrodite_images/'.$data->provider_id.'/animated_gif/' . $data->file4);
                $image4 = new Imagick($image4Path);
                $image4->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image4);
                $animation->setImageDelay($delay);
                $image4->destroy();
            }
            if ($data->file1_status == 2) {
                $filename = $data->file1;
                $p_name = $providers->fname;
                $filenmber = "WEB 1 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/aphrodite_images/$providers->id/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file2_status == 2) {
                $filename = $data->file2;
                $p_name = $providers->fname;
                $filenmber = "WEB 2 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/aphrodite_images/$providers->id/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file3_status == 2) {
                $filename = $data->file3;
                $p_name = $providers->fname;
                $filenmber = "WEB 3 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/aphrodite_images/$providers->id/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file4_status == 2) {
                $filename = $data->file4;
                $p_name = $providers->fname;
                $filenmber = "WEB 4 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/aphrodite_images/$providers->id/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file1_status==1 || $data->file2_status==1 || $data->file3_status==1 || $data->file4_status==1) {
                $img = time() . '.gif';
                $animationPath = 'storage/aphrodite_images/'.$data->provider_id.'/animated_gif'.'/'. $img;
                $animationFullPath = public_path($animationPath);
                $animation->writeImages($animationFullPath, true);
                $animation->destroy();
                
                $gif = DB::table('animated_gif')->where(['provider_id'=>$data->provider_id])->update(['gif_image'=>$img]);

                
                return redirect()->back()->with('message','Gif Create Successfully');
            }
        }
    }
    else{

        $providers = Agent::find($data->agent_id);
        // dd($providers->email);
        $p_mail = $providers->agency_email;
        $data_arr = ['p_id' => $data->agent_id, 'price' => $price->animated_gif_cost, 'listing' => $providers->agency_name];
        Mail::send(['text' => 'animated-gif-approved'], $data_arr, function ($message) use ($providers) {
            $message->to($providers->agency_email)->subject('Animated Gif Approved');
            $message->from('admin@gmail.com', "Aphrodite Collection");
        });

        if ($update == 1) {
            $delay = 100;
            $height = 600;
            $width = 470;
            $animation = new Imagick();
            $animation->setFormat('gif');
            if ($data->file1_status == 1) {
                $image1Path = public_path('storage/agent_images/animated_gif/' . $data->file1);
                // dd($image1Path);
                $image1 = new Imagick($image1Path);
                $image1->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image1);
                $animation->setImageDelay($delay);
                $image1->destroy();
            }
            if ($data->file2_status == 1) {
                $image2Path = public_path('storage/agent_images/animated_gif/' . $data->file2);
                $image2 = new Imagick($image2Path);
                $image2->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image2);
                $animation->setImageDelay($delay);
                $image2->destroy();
            }
            if ($data->file3_status == 1) {
                $image3Path = public_path('storage/agent_images/animated_gif/' . $data->file3);
                $image3 = new Imagick($image3Path);
                $image3->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image3);
                $animation->setImageDelay($delay);
                $image3->destroy();
            }
            if ($data->file4_status == 1) {
                $image4Path = public_path('storage/agent_images/animated_gif/' . $data->file4);
                $image4 = new Imagick($image4Path);
                $image4->resizeImage($width, $height, Imagick::FILTER_LANCZOS, 1);
                $animation->addImage($image4);
                $animation->setImageDelay($delay);
                $image4->destroy();
            }
            if ($data->file1_status == 2) {
                $filename = $data->file1;
                $p_name = $providers->agency_name;
                $filenmber = "WEB 1 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/agent_images/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file2_status == 2) {
                $filename = $data->file2;
                $p_name = $providers->agency_name;
                $filenmber = "WEB 2 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/agent_images/animated_gif";

                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file3_status == 2) {
                $filename = $data->file3;
                $p_name = $providers->agency_name;
                $filenmber = "WEB 3 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/agent_images/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file4_status == 2) {
                $filename = $data->file4;
                $p_name = $providers->agency_name;
                $filenmber = "WEB 4 IMAGE";
                $p_id = $providers->id;
                $path = "/public/storage/agent_images/animated_gif";
                $arr=[$filename,$p_name,$filenmber,$p_id,$path];
                $aa = Mail::to($p_mail)->send(new Admin($arr));
            }
            if ($data->file1_status==1 || $data->file2_status==1 || $data->file3_status==1 || $data->file4_status==1) {
                $img = time() . '.gif';
                $animationPath = 'storage/agent_images/animated_gif/'. $img;
                $animationFullPath = public_path($animationPath);
                $animation->writeImages($animationFullPath, true);
                $animation->destroy();
                
                $gif = DB::table('animated_gif')->where(['agent_id'=>$data->agent_id])->update(['gif_image'=>$img]);         
                return redirect()->back()->with('message','Gif Create Successfully');
            }
        }
    }
        return redirect()->back();

    }

    public function gif_admin_mail_formet(){
        return view('admin.animated_gif.gif_image_mail_formet');
    }

    
}
