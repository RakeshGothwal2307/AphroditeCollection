<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\{Agent, AgentUploadImages};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Mail\ProvidersImageAproval;
use Mail;
use Carbon\Carbon;




class AgentApprovalController extends Controller
{
   public function not_approval_list()
   {
      // dd('ok');
      $data = AgentUploadImages::with('agent')->where(['approval_status' => '2'])->get();
      // dd($data);
      return view('admin.agent_image_approval.not_approved_list', compact('data'));
   }
   public function approval_list()
   {
      $data = AgentUploadImages::with('agent')->where(['approval_status' => '1'])->get();

      return view('admin.agent_image_approval.provider_approved_list', compact('data'));
   }
   public function not_approval_list_check($id)
   {
      $data = Agent::where('id', $id)->with('a_images')->first();
      return view('admin.agent_image_approval.not_approval_list_check', compact('data'));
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
      if ($request->status == 2) {
         DB::table('agent_upload_images')
            ->where('agent_id', $request->Provider_id)->update([$request->name => $request->status]);
         $provider = Agent::find($request->Provider_id);
         // $msg = [
         //    'provider_name' => $provider->fname,
         //    'image' => asset('public/aphrodite_images/' . $request->Provider_id . '/' . $request->filename),
         //    'file_name' => $request->image_name,
         // ];
         // Mail::to($provider->email)->send(new ProvidersImageAproval($msg));
         return response()->json('rejected');
      } else {
         if ($request->name == 'approval_status') {
            $images = DB::table('agent_upload_images')->where('agent_id', $request->Provider_id)->first();
            $all_images = [$images->file1_status == 1 ? $images->thumbnail : null];

            // dd($arr);
            DB::table('agent_upload_images')
               ->where('agent_id', $request->Provider_id)->update([$request->name => $request->status, 'all_images' => $all_images,'last_approval_date'=>Carbon::now()]);
            return response()->json('all_approved');
         } else {
            DB::table('agent_upload_images')
               ->where('agent_id', $request->Provider_id)->update([$request->name => $request->status]);
            return response()->json('approved');
         }
      }
   }
}
