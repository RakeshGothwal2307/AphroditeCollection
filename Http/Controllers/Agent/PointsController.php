<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;


use App\Models\Provider;
use App\Models\{Country, State, City, Upgrade_Pricing};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;





class PointsController extends Controller
{
   public function payment_history()
   {
      return view('agent.payment-history');
   }

   public function purchase_point()
   {
      $id = auth()->guard('agent')->user()->id;
      $totalPoints = DB::table('agent_points_table')->where(['agent_id' => $id])->first();
      return view('agent.purchase-point',compact('totalPoints'));
   }

   public function go_to_payment_option(Request $request)
   {
      if ($request->point == 0) {
         return redirect()->back()->with('info', 'Please Fill the Amount.');
      } elseif ($request->point <= 19) {
         return redirect()->back()->with('info', 'Please Purchase minimum $20 dollers points.');
      } elseif ($request->point >= 20 && $request->point <= 300) {
         $amount = $request->point;
         $points = $request->point;
         $total_points = $request->total_points;
         return view('agent.go-to-payment-option', compact('amount', 'points', 'total_points'));
      } elseif ($request->point >= 301 && $request->point <= 700) {
         $points = $request->point * 10 / 100;
         $points = $points + $request->point;
         $amount = $request->point;
         $total_points = $request->total_points;
         return view('agent.go-to-payment-option', compact('amount', 'points', 'total_points'));
      } elseif ($request->point >= 701 && $request->point <= 1000) {
         $points = $request->point * 15 / 100;
         $points = $points + $request->point;
         $amount = $request->point;
         $total_points = $request->total_points;
         return view('agent.go-to-payment-option', compact('amount', 'points', 'total_points'));
      } elseif ($request->point >= 1001 && $request->point <= 1200) {
         $points = $request->point * 20 / 100;
         $points = $points + $request->point;
         $amount = $request->point;
         $total_points = $request->total_points;
         return view('agent.go-to-payment-option', compact('amount', 'points', 'total_points'));
      } elseif ($request->point >= 1201 && $request->point <= 2500) {
         $points = $request->point * 25 / 100;
         $points = $points + $request->point;
         $amount = $request->point;
         $total_points = $request->total_points;
         return view('agent.go-to-payment-option', compact('amount', 'points', 'total_points'));
      } 
      elseif ($request->point >= 2501) {
         return redirect()->back()->with('info', 'Sorry, You can Purchase maximum $2500 dollers points.');
      }
   }

   public function payment(Request $request)
   {
     
      $id = auth()->guard('agent')->id();
      $point = round($request->points);
      $totalPoints = DB::table('agent_points_table')->where(['agent_id' => $id])->first();
      $updatePoints = DB::table('agent_points_table')->where(['agent_id' => $id])->update(['points' => $point + $totalPoints->points]);

      $insertPoints = DB::table('agent_points_history')->insert(
          [
            'agent_id' => $id, 'total_points' => $point + $totalPoints->points,
            'description' => $point . ' Purchase Points', 'added' => $point,
          ]
      );
      return redirect()->route('agent.dashboard')->with('success', ' We’re glad to inform you that we have confirmed your payment. Thank you!');
   }

   public function point_report()
   {
      $login_id = auth()->guard('agent')->id();
      $total_points = DB::table('agent_points_table')->where(['agent_id'=>$login_id])->first();
      $data = DB::table('agent_points_history')
      ->leftjoin('cities','agent_points_history.city', '=' , 'cities.id')
      ->leftjoin('states','agent_points_history.state', '=' , 'states.id')
      ->select('agent_points_history.*', 'states.name as state','cities.name as city')->where('agent_points_history.agent_id',$login_id)->orderBy('id', 'desc')
      ->get();
      // dd($data);
      return view('agent.points-report',compact('data','total_points'));
   }
}
