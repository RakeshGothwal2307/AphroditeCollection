<?php

namespace App\Http\Controllers\client;

use App\Http\Controllers\Controller;
use App\Models\{Client, Provider};
use App\Mail\Clients;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;




class TrackingController extends Controller
{
    public function delete_client_track($id)
    {

        $var = DB::table('client_tracking')->where(['id' => $id])->delete();
        return redirect()->back();
    }

    public function delete_nonac_track($id)
    {
        $var = DB::table('non-ac-track')->where(['id' => $id])->delete();
        return redirect()->back();
    }

    public function client_manage()
    {
        $login_id = auth()->guard('member')->id();
        $mail_folder = DB::table('mail_manage_folder')->where('client_id',$login_id)->get();
        return view('client.client_manage',compact('mail_folder'));
    }

    public function create_manage_folder(Request $request)
    {
        $login_id = auth()->guard('member')->id();
        $folder_check = DB::table('mail_manage_folder')->where('client_id', $login_id)->get();
        foreach ($folder_check as $key => $value) {
            if ($value->folder_name === $request->folder_name) {
                return response()->json([
                    'details' => '0'
                ]);
            }
        }
        $mail_manage_folder = DB::table('mail_manage_folder')->insert(['client_id' => $login_id, 'folder_name' => $request->folder_name,'mails'=>json_encode([])]);
        return response()->json([
            'details' => $request->folder_name
        ]);
    }

    public function edit_manage_folder(Request $request){
        // dd($request->all());
        $mail_manage_folder = DB::table('mail_manage_folder')->where('id',$request->id)->update(['folder_name' => $request->folder_name]);
        return redirect()->back();
    }

    public function client_manage_remove(Request $request){
        $mail_manage_folder = DB::table('mail_manage_folder')->where('id',$request->id)->delete();
        return redirect()->back();  
    }

    public function client_manage_remove_all(){
        $mail_manage_folder = DB::table('mail_manage_folder')->where('client_id',auth()->guard('member')->id())->delete();
        return redirect()->back();
    }

    
}  
