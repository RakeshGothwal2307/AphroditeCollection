<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\Client;
use App\Mail\Clients;
use ClientHelper;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class PhotosController extends Controller
{
    public function client_edit_images(Request $request)
    {
        // dd($request->all());
        $image = $request->img;
        return view('client.edit_image', compact('image'));
    }

    public function client_edit_images2(Request $request)
    {
        $login_id = auth()->guard('member')->id();
        $image = $request->image_data;
        if ($request->imgNo == 'thumb') {
            $imageName = ClientHelper::client_edit_img($image);
            $insertFile = DB::table('client_images')->where(['client_id' => $login_id])->update(['file1' => $imageName, 'status' => 0, 'file1_status' => 0]);
            return redirect()->route('update.client.photos')->with('success', 'Image Successfully Uploaded');
        } else {
            $imageName = ClientHelper::client_edit_img($image);
            $insertFile = DB::table('client_images')->where(['client_id' => $login_id])->update([$request->imgNo => $imageName, 'status' => 0, $request->imgNo . '_status' => 0]);
            return redirect()->route('update.client.photos')->with('success', 'Image Successfully Uploaded');
        }
    }

    public function update_client_photos()
    {
        $login_id = auth()->guard('member')->id();
        // dd($login_id);
        $data = DB::table('client_images')->where(['client_id' => $login_id])->first();
        // dd($data);
        return view('client.update-client-photos', compact('data'));
    }



    public function client_images_submit_btn(Request $request)
    {
        $request->session()->forget('session_client_file1');
        $request->session()->forget('session_client_file2');
        $request->session()->forget('session_client_file3');
        $request->session()->forget('session_client_file4');
        $request->session()->forget('session_client_file5');
        $request->session()->forget('session_client_file6');

        $login_id = auth()->guard('member')->id();
        $status = DB::table('client_images')->where(['client_id' => $login_id])->update(['status' => 2, 'file1_charge' => 'discharge', 'file2_charge' => 'discharge', 'file3_charge' => 'discharge', 'file4_charge' => 'discharge', 'file5_charge' => 'discharge', 'file6_charge' => 'discharge']);
        return redirect()->back();
    }

    public function client_images_paid_btn(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $client = Client::find($login_id);
        $fname = $client->fullname;
        $img = $request->img;
        $points = DB::table('client_points_table')->where('client_id', $login_id)->first();
        // dd($fileNo);
        return view('client.client_images_paid_update', compact('fname', 'img','points'));
    }

    public function client_images_paid_btn2(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('member')->id();
        $images = DB::table('client_images')->where(['client_id' => $login_id])->first();

        $charge = $request->charge;
        $file1 = $images->file1;
        $file2 = $images->file2;
        $file3 = $images->file3;
        $file4 = $images->file4;
        $file5 = $images->file5;
        $file6 = $images->file6;
        $imgNo = $request->img;

        if ($charge == 'charge') {
            $t_points = DB::table('client_points_table')->where(['client_id' => $login_id])->first();
            $points_history = DB::table('client_points_history')->insert([
                'client_id' => $login_id, 'total_points' => $t_points->points - 20,
                'description' => 'Points deducted for Image', 'deducted' => 20
            ]);
            $t_points_upd = DB::table('client_points_table')->where(['client_id' => $login_id])->update(['points'=>$t_points->points-20]);
            // dd($t_points_upd);
        }
        if ($charge == 'charge' && $request->img == 'thumb') {
            Session::put(['session_client_file1' => $file1]);
            $update = DB::table('client_images')->where(['client_id' => $login_id])->update(['file1_charge' => $charge, 'status' => 0]);
            return redirect()->route('update.client.photos');
        } elseif ($charge == 'charge' && $request->img == 'file2') {
            // dd('file2');
            Session::put(['session_client_file2' => $file2]);
            $update = DB::table('client_images')->where(['client_id' => $login_id])->update(['file2_charge' => $charge, 'status' => 0]);
            return redirect()->route('update.client.photos');
        } elseif ($charge == 'charge' && $request->img == 'file3') {
            Session::put(['session_client_file3' => $file3]);
            $update = DB::table('client_images')->where(['client_id' => $login_id])->update(['file3_charge' => $charge, 'status' => 0]);
            return redirect()->route('update.client.photos');
        } elseif ($charge == 'charge' && $request->img == 'file4') {
            Session::put(['session_client_file4' => $file4]);
            $update = DB::table('client_images')->where(['client_id' => $login_id])->update(['file4_charge' => $charge, 'status' => 0]);
            return redirect()->route('update.client.photos');
        } elseif ($charge == 'charge' && $request->img == 'file5') {
            Session::put(['session_client_file5' => $file5]);
            $update = DB::table('client_images')->where(['client_id' => $login_id])->update(['file5_charge' => $charge, 'status' => 0]);
            return redirect()->route('update.client.photos');
        } elseif ($charge == 'charge' && $request->img == 'file6') {
            Session::put(['session_client_file6' => $file6]);
            $update = DB::table('client_images')->where(['client_id' => $login_id])->update(['file6_charge' => $charge, 'status' => 0]);
            return redirect()->route('update.client.photos');
        } elseif ($charge == 'discharge') {
            return redirect()->route('update.client.photos');
        }
    }



    public function remove_client_images(Request $request)
    {
        // dd($request->all());
        // dd(Session::get('session_client_file1'));
        $login_id = auth()->guard('member')->id();
        if (($request->image == 1) && (Session::has('session_client_file1'))) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file1' => Session::get('session_client_file1')]);
            return redirect()->back();
        } elseif ($request->image == 1) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file1' => null]);
            return redirect()->back();
        }

        if (($request->image == 2) && ((Session::has('session_client_file2')))) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file2' => Session::get('session_client_file2')]);
            return redirect()->back();
        } elseif ($request->image == 2) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file2' => null]);
            return redirect()->back();
        }

        if (($request->image == 3) && ((Session::has('session_client_file3')))) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file3' => Session::get('session_client_file3')]);
            return redirect()->back();
        } elseif ($request->image == 3) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file3' => null]);
            return redirect()->back();
        }

        if (($request->image == 4) && ((Session::has('session_client_file4')))) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file4' => Session::get('session_client_file4')]);
            return redirect()->back();
        } elseif ($request->image == 4) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file4' => null]);
            return redirect()->back();
        }

        if (($request->image == 5) && ((Session::has('session_client_file5')))) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file5' => Session::get('session_client_file5')]);
            return redirect()->back();
        } elseif ($request->image == 5) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file5' => null]);
            return redirect()->back();
        }

        if (($request->image == 6) && ((Session::has('session_client_file6')))) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file6' => Session::get('session_client_file6')]);
            return redirect()->back();
        } elseif ($request->image == 6) {
            $delete = DB::table('client_images')->where(['client_id' => $login_id])->update(['file6' => null]);
            return redirect()->back();
        }
    }
}
