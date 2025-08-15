<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\{Provider, UploadImages};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Mail\ProvidersImageAproval;
use Mail;
use Carbon\Carbon;




class ProviderApprovalController extends Controller
{
   public function not_approval_list()
   {
      $data = UploadImages::with('provider')->where(['approval_status' => '2'])->get();
      // dd($data);
      return view('admin.provider_image_approval.not_approved_list', compact('data'));
   }
   public function approval_list()
   {
      $data = UploadImages::with('provider')->where(['approval_status' => '1'])->get();

      return view('admin.provider_image_approval.provider_approved_list', compact('data'));
   }
   public function not_approval_list_check($id)
   {
      $data = Provider::where('id', $id)->with('images')->first();
      return view('admin.provider_image_approval.not_approval_list_check', compact('data'));
   }
   public function approval_list_check($id)
   {
      $data = Provider::where('id', $id)->with('images')->first();
      $data1 = Provider::find($id);

      return view('admin.provider_image_approval.approval_list_check', compact('data', 'data1'));
   }

   public function status_approval(Request $request)
   {
      // dd($request->all());
      $p_data= Provider::find($request->Provider_id);
      if ($request->status == 2) {
         // dd('ok');
         DB::table('upload_images')
            ->where('Provider_id', $request->Provider_id)->update([$request->name => $request->status]);
         $provider = Provider::find($request->Provider_id);
         $msg = [
            'provider_name' => $provider->fname,
            'image' => asset('public/storage/aphrodite_images/' . $request->Provider_id . '/' . $request->filename),
            'file_name' => $request->image_name,
         ];
         Mail::to($provider->email)->send(new ProvidersImageAproval($msg));
         return response()->json('rejected');
      } else {
         if ($request->name == 'approval_status') {
            // dd('ok1');
            $images = DB::table('upload_images')->where('Provider_id', $request->Provider_id)->first();
            $all_images = [$images->file1_status == 1 ? $images->thumbnail : null, $images->file2_status == 1 ? $images->file2 : null, $images->file3_status == 1 ? $images->file3 : null, $images->file4_status == 1 ? $images->file4 : null, $images->file5_status == 1 ? $images->file5 : null, $images->file6_status == 1 ? $images->file6 : null];
            foreach ($all_images as $i) {
               if ($i != null) {
                  $arr[] = $i;
               }
            }
            // dd($arr);
            DB::table('upload_images')
               ->where('Provider_id', $request->Provider_id)->update([$request->name => $request->status, 'all_images' => $arr, 'last_approval_date' => Carbon::now()]);
               $data = array('p_id' => $request->Provider_id);
               Mail::send(['text' => 'provider-image-approval'], $data, function ($message) use ($p_data) {
                  $message->to($p_data->email, 'Aphrodite Collection')->subject('Provider Image Approval');
                  $message->from('admin@gmail.com', 'Aphrodite Collection');
               });
               return response()->json('all_approved');
            } else {
            DB::table('upload_images')
               ->where('Provider_id', $request->Provider_id)->update([$request->name => $request->status]);
            return response()->json('approved');
         }
      }
   }
}
