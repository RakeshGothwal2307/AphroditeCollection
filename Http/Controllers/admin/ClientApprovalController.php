<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Mail\ClientImageReject;
use Illuminate\Support\Facades\DB;
use App\Models\{Client, ClientImages};
use Illuminate\Http\Request;
use Mail;
use Carbon\Carbon;

class ClientApprovalController extends Controller
{
   public function not_approval_list()
   {
      $data = ClientImages::with('client')->where(['status' => '2'])->orderBy('id','desc')->get();

      return view('admin.client_image_approval.not_approved_list', compact('data'));
   }
   public function approval_list()
   {
      // dd('ok');
      $data = ClientImages::with('client')->where(['status' => '1'])->orderBy('id','desc')->get();
      // dd($data);

      return view('admin.client_image_approval.client_approved_list', compact('data'));
   }
   public function not_approval_list_check($id)
   {
      $client = Client::where('id', $id)->with('client_image')->first();
      return view('admin.client_image_approval.not_approval_list_check', compact('client'));
   }
   public function approval_list_check($id)
   {
      $client = Client::where('id', $id)->with('client_image')->first();
      return view('admin.client_image_approval.approval_list_check', compact('client'));
   }
   public function status_approval(Request $request)
   {
      // dd($request->all());
      if ($request->status == 2) {
         DB::table('client_images')
            ->where('client_id', $request->client_id)->update([$request->name => $request->status]);
         $client = Client::find($request->client_id);
         $msg = [
            'client_name' => $client->fullname,
            'image' => asset('public/client-images/' . $request->client_id . '/' . $request->filename),
            'file_name' => $request->image_name,
         ];
         Mail::to($client->email)->send(new ClientImageReject($msg));
         return response()->json('rejected');
      } else {
         $images = ClientImages::where('client_id',$request->client_id)->first();
         $all_images = [$images->file1_status == 1 ? $images->file1 : null, $images->file2_status == 1 ? $images->file2 : null, $images->file3_status == 1 ? $images->file3 : null, $images->file4_status == 1 ? $images->file4 : null, $images->file5_status == 1 ? $images->file5 : null, $images->file6_status == 1 ? $images->file6 : null];
            foreach ($all_images as $i) {
               if ($i != null) {
                  $arr[] = $i;
               }
            }
            if ($request->name == 'status') {
            // dd($arr);
            DB::table('client_images')
               ->where('client_id', $request->client_id)->update([$request->name => $request->status,'all_images'=>$arr,'last_approval_date'=>Carbon::now()]);
               
            return response()->json('all_approved');
         } else {
            DB::table('client_images')
               ->where('client_id', $request->client_id)->update([$request->name => $request->status]);
            return response()->json('approved');
         }
      }
   }
}
