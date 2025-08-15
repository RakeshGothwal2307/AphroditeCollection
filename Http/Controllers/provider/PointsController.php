<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;


use App\Models\Provider;
use App\Models\{Country,State,City,Upgrade_Pricing};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;





class PointsController extends Controller
{
   public function earn_points()
   {
      return view('provider.earn-points');
   }
   public function getting_earn_points(Request $request)
   {
      // dd($request->all());
      $id = Auth::guard('provider')->id();
      $points = 60;
      $var = $request->date;
      $toDate = Carbon::parse($var);
      $fromDate = Carbon::now();

      $days = $toDate->diffInDays($fromDate);
      $total_points = $days * $points;


      // $insert_points = DB::table('points_table')->updateOrInsert(
      //    ['provider_id' => $id],
      //    ['points' => $total_points, 'start_on' => $fromDate, 'ends_on' => $toDate, 'ad_type' => $request->ad_type]
      // );
      // $insert_history = DB::table('points_history')->Insert(
      //    ['provider_id' => $id, 'points' => $total_points,'ad_type' => $request->ad_type]
      // );
      $update_provider =Provider::where(['id'=>$id])->update(
         ['updated_at' => $toDate]
      );
      return redirect()->back();
   }

   public function points_report()
   {
      $login_id = auth()->guard('provider')->id();
      $total_points = DB::table('points_table')->where(['provider_id'=>$login_id])->first();
      $data = DB::table('points_history')
      ->leftjoin('cities','points_history.city', '=' , 'cities.id')
      ->leftjoin('states','points_history.state', '=' , 'states.id')
      ->select('points_history.*', 'states.name as state','cities.name as city')->where('points_history.provider_id',$login_id)->orderBy('id', 'desc')
      ->get();
      // dd($data);
      return view('provider.points-report',compact('data','total_points'));
   }

   public function points_rewards(){

      $data = auth()->guard('provider')->id();
      $data2 = Provider::find($data);
        $country = Country::find($data2->country);
        $state = State::find($data2->state);
        $city = City::find($data2->city);
      $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
        if ($upgrade != null) {
            $price = Upgrade_Pricing::where(['city' => $city->id])->first();
        } else {
            $price = DB::table('other_upgrades_pricing')->first();
        }
        $total_points = DB::table('points_table')->where(['provider_id'=>$data])->first();
        $gif_upgrade = DB::table('animated_gif')->where(['provider_id' => $data])->first();
        $feature_ad = DB::table('feature_ad')->where(['city' => $data2->city, 'state' => $data2->state, 'provider_id' => $data])->first();
        $top10 = DB::table('top10_placement')->where(['city' => $data2->city, 'state' => $data2->state, 'provider_id' => $data])->first();
      //   dd($price);
      return view('provider.point-rewards',compact('price','data2','total_points','gif_upgrade','feature_ad','top10'));
   }
}
