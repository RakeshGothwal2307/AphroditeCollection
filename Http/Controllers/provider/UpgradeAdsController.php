<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Provider;
use App\Models\Country;
use App\Models\State;
use App\Models\City;
use App\Models\{AnimatedGif, Upgrade_Pricing, Visiting};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;





class UpgradeAdsController extends Controller
{
    public function top_10_placement(Request $request)
    {
        // dd($request->all());
        $data = auth()->guard('provider')->id();
        $type = $request->type;        
        $v_id = $request->v_id;
        $provider = Provider::find($data);
        $visiting = Visiting::find($v_id);
        $city = City::find($visiting->city);
        $v_end_date = $request->v_end_date;
        $upgrade = Upgrade_Pricing::where(['city' => $city->id])->first();
        if ($type == 'Top 10') {
            if ($upgrade != null) {
                $v_price = Upgrade_Pricing::where(['city' => $city->id])->first();
                $price = $v_price->placement_cost;
            } else {
                $v_price = DB::table('other_upgrades_pricing')->first();
                $price = $v_price->placement_cost;
            }
        } elseif ($type == "Featured Ad") {
            if ($upgrade != null) {
                $v_price = Upgrade_Pricing::where(['city' => $city->id])->first();
                $price = $v_price->featured_ad_cost;
            } else {
                $v_price = DB::table('other_upgrades_pricing')->first();
                $price = $v_price->featured_ad_cost;
            }
        } else {
            $price = '20';
        }
        $total_points = DB::table('points_table')->where(['provider_id' => $data])->first();
        // dd($total_points);
        return view('provider.top_10_placement', compact('provider', 'type', 'v_id', 'price', 'total_points', 'v_end_date'));
    }

    public function post_top_10_placement(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $v_id = $request->v_id;
        $type = $request->type;
        $diff = $request->diff;
        $now_date = $request->now_date;
        $end_date = $request->end_date;
        $t_point = $request->t_point;
        $vis_data = DB::table('visiting_ad')->where(['id' => $v_id])->first();
        $points_update = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $t_point - $diff]);
        if ($type == 'Top 10') {
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $login_id, 'total_points' => $t_point - $diff,
                    'description' => $diff . ' points used to purchase Top 10 Upgrade', 'deducted' => $diff,
                    'city' => $vis_data->city, 'state' => $vis_data->state
                ]
            );
            $top_10 = DB::table('top10_placement')->insert([
                'provider_id' => $login_id, 'name' => $vis_data->name, 'state' => $vis_data->state, 'city' => $vis_data->city,
                'ad_begins_on' => $now_date, 'ad_end_on' => $end_date, 'vis_id' => $v_id, 'points' => $diff,
            ]);
            return response()->json(['message' => 'Ad successfully added']);
        } elseif ($type == 'Featured Ad') {
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $login_id, 'total_points' => $t_point - $diff,
                    'description' => $diff . ' points used to Feature Ad Upgrade', 'deducted' => $diff,
                    'city' => $vis_data->city, 'state' => $vis_data->state
                ]
            );
            $top_10 = DB::table('feature_ad')->insert([
                'provider_id' => $login_id, 'name' => $vis_data->name, 'state' => $vis_data->state, 'city' => $vis_data->city,
                'ad_begins_on' => $now_date, 'ad_end_on' => $end_date, 'vis_id' => $v_id, 'points' => $diff,
            ]);
            return response()->json(['message' => 'Ad successfully added']);
        } else {
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $login_id, 'total_points' => $t_point - $diff,
                    'description' => $diff . ' points used to extend visiting ad', 'deducted' => $diff,
                    'city' => $vis_data->city, 'state' => $vis_data->state
                ]
            );
            $top_10 = DB::table('visiting_ad')->where(['id' => $v_id])->update([
                'ad_end_on' => $end_date , 'expire_status' => 0
            ]);
            return response()->json(['message' => 'Ad successfully added']);
        }
    }

    public function delete_top_10_placement(Request $request)
    {
        $id = $request->id;
        if ($request->type == 'Top 10') {
            $top_10 = DB::table('top10_placement')->where(['id' => $id])->delete();
            return response()->json();
        } elseif ($request->type == 'Featured Ad') {
            $top_10 = DB::table('feature_ad')->where(['id' => $id])->delete();
            return response()->json();
        }
    }


    public function top_10(Request $request)
    {
        return view('provider.top_10_placement1');
    }

    public function gettop_10_placement_2()
    {
        // dd('kf');
        $id = auth()->guard('provider')->id();
        $data2 = Provider::with(['countries', 'States', 'Cities'])->find($id);
        $state = State::find($data2->state);
        $city = City::find($data2->city);
        $upgrade = Upgrade_Pricing::where(['city' => $data2->city])->first();
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();
        if ($upgrade == null) {
            $price = DB::table('other_upgrades_pricing')->first();
        } else {
            $price = Upgrade_Pricing::where(['city' => $data2->city])->first();
        }
        $data = 'top_10';
        return view('provider.top-10-placement1', ['arr' => $data, 'arr2' => $data2, 'state' => $state, 'city' => $city, 'price' => $price, 'total_points' => $total_points]);
    }

    public function top_10_placement_2(Request $request)
    {
        // dd($request->all());
        $id = auth()->guard('provider')->id();
        
        $data2 = Provider::with(['Countries', 'States', 'Cities'])->find($id);
        $state = State::find($data2->state);
        $city = City::find($data2->city);
        $upgrade = Upgrade_Pricing::where(['city' => $data2->city])->first();
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();
        if ($upgrade == null) {            
            $price = DB::table('other_upgrades_pricing')->first();
        } else {
            $price = Upgrade_Pricing::where(['city' => $data2->city])->first();
        }

        $data = $request->has('top_10_placement') ? 'top_10' : 'featured_ad';
        
        if ($request->has('top_10_placement')  && $request->top_10_placement == 'top_10') {
            return view('provider.top-10-placement1', ['arr' => $data, 'arr2' => $data2, 'state' => $state, 'city' => $city, 'price' => $price, 'total_points' => $total_points]);
        } elseif ($request->featured_ad == 'featured_ad') {            
            return view('provider.top-10-placement1', ['arr' => $data, 'arr2' => $data2, 'state' => $state, 'city' => $city, 'price' => $price, 'total_points' => $total_points]);
        }
    }

    public function feature_ad()
    {
        $data = auth()->guard('provider')->id();
        $all_country = Country::all();
        $data2 = Provider::find($data);
        $country = Country::find($data2->country);
        $state = State::find($data2->state);
        $city = City::find($data2->city);
        return view('provider.feature_ad', compact('data2', 'country', 'state', 'city', 'all_country'));
    }

    public function animated_gif()
    {
        $id = auth()->guard('provider')->id();
        $data2 = Provider::with('countries', 'States', 'Cities')->find($id);
        $state = State::find($data2->state);
        $city = City::find($data2->city);
        $upgrade = Upgrade_Pricing::where(['city' => $data2->city])->first();
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();
        if ($upgrade == null) {
            $price = DB::table('other_upgrades_pricing')->first();
        } else {
            $price = Upgrade_Pricing::where(['city' => $data2->city])->first();
        }
        return view('provider.animated_gif', compact('data2', 'state', 'city', 'price', 'total_points'));
    }

    public function pay_animated_gif(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        $gif = AnimatedGif::create(['provider_id' => $login_id, 'file_charge' => 'charge', 'city' => $request->city]);
        $gifimg = DB::table('animated_gif')->insert(['provider_id' => $login_id]);
        $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();

        if ($gifimg) {
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $login_id, 'total_points' => $total_points->points - $request->point,
                    'description' => $request->point . ' points used to purchase Animated GIF Upgrade', 'deducted' => $request->point,
                    'city' => $request->city, 'state' => $request->state
                ]
            );
            if ($insert_points) {
                $update_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $total_points->points - $request->point]);
            }
        }
        return response()->json();
    }

    public function update_pricing()
    {
        $login_id = auth()->guard('provider')->id();
        $otherPrice = DB::table('other_upgrades_pricing')->first();
        $total_gif_img = DB::table('gifimages')->get();
        $data = DB::table('upgrade__pricings')
            ->join('countries', 'upgrade__pricings.country', '=', 'countries.id')
            ->join('cities', 'upgrade__pricings.city', '=', 'cities.id')
            ->select('upgrade__pricings.*', 'cities.name as city')->get();
        // dd($data);


        return view('provider.update_pricing', compact('otherPrice', 'data', 'total_gif_img'));
    }


    public function feature_ad_purchase_page()
    {
        $id = auth()->guard('provider')->id();
        $provider = Provider::with(['countries', 'States', 'Cities'])->find($id);
        $state = State::find($provider->state);
        $city = City::find($provider->city);
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();

        $upgrade = Upgrade_Pricing::where(['city' => $provider->city])->first();
        if ($upgrade == null) {
            $price = DB::table('other_upgrades_pricing')->first();
        } else {
            $price = Upgrade_Pricing::where(['city' => $provider->city])->first();
        }
        return view('provider.feature_ad_purchase_page', compact('provider', 'total_points', 'price'));
    }

    public function feature_ad_terms_page()
    {
        $id = auth()->guard('provider')->id();
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();
        return view('provider.feature_ad_terms_page', compact('total_points'));
    }


    public function delete_gif(Request $request)
    {
        $id = $request->id;
        $gif_img = DB::table('gifimages')->where(['provider_id' => $id])->delete();
        $animated_gif = DB::table('animated_gif')->where(['provider_id' => $id])->delete();
        return response()->json();
    }


    public function delete_ad(Request $request)
    {
        $id = $request->id;
        $gif_img = DB::table('feature_ad')->where(['id' => $id])->delete();
        return response()->json();
    }


    public function delete_top10(Request $request)
    {
        $id = $request->id;
        $gif_img = DB::table('top10_placement')->where(['id' => $id])->delete();
        return response()->json();
    }

    public function delete_visiting_ad($id)
    {
        $visiting_img = DB::table('visiting_ad')->where(['id' => $id])->delete();
        return redirect()->back();
    }


    public function create_new_feature_add()
    {
        $id = auth()->guard('provider')->id();
        $data = Provider::find($id);
        $country = Country::all();
        return view('provider.create_new_feature_add', compact('data', 'country'));
    }


    public function store_feature_ad_create_new_visiting_ad_2_1(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
        // dd($total_points);
        $create_ad = DB::table('feature_ad')->updateOrInsert(
            [
                'provider_id' => $request->id
            ],
            [
                'name' => $request->name,
                'country' => $request->country,
                'state' => $request->state,
                'city' => $request->city,
                'donation_1' => json_encode($request->donation),
                'outcalls_1' => json_encode($request->outcalls_1),
                'outcalls_2' => json_encode($request->outcalls_2),
                'schedule' => json_encode($request->schedule),
                'ad_begins_on' => Carbon::now()->format('M m,Y'),
                'ad_end_on' => $request->end_on_date,
                'status' => null,
                'points' => null,
            ]
        );
        if ($create_ad) {
            $state = State::find($request->state);
            $city = City::find($request->city);
            $upgrade = Upgrade_Pricing::where(['city' => $request->city])->first();

            $others = DB::table('other_upgrades_pricing')->first();
            if ($upgrade == null) {
                if ($others) {
                    $insert_points = DB::table('points_history')->insert(
                        [
                            'provider_id' => $login_id, 'total_points' => $total_points->points - $others->featured_ad_cost,
                            'description' => $others->featured_ad_cost . ' points used to purchase Feature Ad Upgrade', 'deducted' => $others->featured_ad_cost,
                            'city' => $city->id, 'state' => $state->id
                        ]
                    );
                }
            } else {
                $insert_points = DB::table('points_history')->insert(
                    [
                        'provider_id' => $login_id, 'total_points' => $total_points->points - $others->featured_ad_cost,
                        'description' => $upgrade->featured_ad_cost . ' points used to purchase Feature Ad Upgrade', 'deducted' => $upgrade->featured_ad_cost,
                        'city' => $city->id, 'state' => $state->id
                    ]
                );
            }
            $update_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $total_points->points - $others->featured_ad_cost]);
        }
        return redirect()->route('provider.dashboard')->with('message', ' ad successfully added');
    }


    public function purchase_feature_ad(Request $request)
    {

        $id = Auth::guard('provider')->id();
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();
        $insert_ad = DB::table('feature_ad')->updateOrInsert(
            [
                'provider_id' => $id, 'ad_end_on' => $request->ad_end_on, 'ad_begins_on' => $request->ad_begins_on,
                'state' => $request->state, 'city' => $request->city, 'name' => $request->name, 'points' => $request->point
            ]
        );

        if ($insert_ad) {
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $id, 'total_points' => $total_points->points - $request->point,
                    'description' => $request->point . ' points used to purchase Feature Ad Upgrade', 'deducted' => $request->point,
                    'city' => $request->city, 'state' => $request->state
                ]
            );
            if ($insert_points) {
                $update_points = DB::table('points_table')->where(['provider_id' => $id])->update(['points' => $total_points->points - $request->point]);

                if ($update_points) {
                    return response()->json();
                }
            }
        }
    }

    public function purchase_top10(Request $request)
    {
        $id = Auth::guard('provider')->id();
        $total_points = DB::table('points_table')->where(['provider_id' => $id])->first();

        $insert_to10 = DB::table('top10_placement')->updateOrInsert(
            [
                'provider_id' => $id, 'provider_id' => $id, 'ad_end_on' => $request->ad_end_on, 'ad_begins_on' => $request->ad_begins_on,
                'state' => $request->state, 'city' => $request->city, 'name' => $request->name, 'points' => $request->point
            ]
        );
        if ($insert_to10) {
            $insert_points = DB::table('points_history')->insert(
                [
                    'provider_id' => $id, 'total_points' => $total_points->points - $request->point,
                    'description' => $request->point . ' points used to purchase Top 10 Placement Upgrade', 'deducted' => $request->point,
                    'city' => $request->city, 'state' => $request->state
                ]
            );
            if ($insert_points) {
                $update_points = DB::table('points_table')->where(['provider_id' => $id])->update(['points' => $total_points->points - $request->point]);

                if ($update_points) {
                    return response()->json();
                }
            }
        }
        return response()->json();
    }



    public function animated_uplodes_images()
    {
        $login_id = auth()->guard('provider')->id();

        $data = AnimatedGif::where(['provider_id' => $login_id])->first();

        return view('provider.animated_uplodes_images', compact('data'));
    }

    public function insert_gifimage_uplode(Request $request)
    {
        // dd($request->all());
        $random = rand(10000, 100000);
        $login_id = auth()->guard('provider')->id();

        $session = $request->status;

        $images = AnimatedGif::where(['provider_id' => $login_id])->first();
        if ($session == 'session') {
            $s_file1 = $images->file1;
            $s_file2 = $images->file2;
            $s_file3 = $images->file3;
            $s_file4 = $images->file4;
            if ($images->file1_status != 2) {
                Session::put(['session_file1' => $s_file1]);
            }
            if ($images->file2_status != 2) {
                Session::put(['session_file2' => $s_file2]);
            }
            if ($images->file3_status != 2) {
                Session::put(['session_file3' => $s_file3]);
            }
            if ($images->file4_status != 2) {
                Session::put(['session_file4' => $s_file4]);
            }
            $update = AnimatedGif::where(['provider_id' => $login_id])->update(['file_charge' => 'charge']);
        }

        $file1 = $request->file('file1');
        $file2 = $request->file('file2');
        $file3 = $request->file('file3');
        $file4 = $request->file('file4');

        if ($file1) {
            $var1 = $random . '.' . $file1->getClientOriginalExtension();
            $file1->move('public/storage/aphrodite_images/' . $login_id . '/animated_gif', $var1);
            $insertFile1 = AnimatedGif::where(['provider_id' => $login_id])->update(['file1' => $var1, 'status' => 0, 'file1_status' => 0]);
        } elseif ($file2) {
            $var2 = $random . '.' . $file2->getClientOriginalExtension();
            $file2->move('public/storage/aphrodite_images/' . $login_id . '/animated_gif', $var2);
            $insertFile2 = AnimatedGif::where(['provider_id' => $login_id])->update(['file2' => $var2, 'status' => 0, 'file2_status' => 0]);
        } elseif ($file3) {
            $var3 = $random . '.' . $file3->getClientOriginalExtension();
            $file3->move('public/storage/aphrodite_images/' . $login_id . '/animated_gif', $var3);
            $insertFile3 = AnimatedGif::where(['provider_id' => $login_id])->update(['file3' => $var3, 'status' => 0, 'file3_status' => 0]);
        } elseif ($file4) {
            $var4 = $random . '.' . $file4->getClientOriginalExtension();
            $file4->move('public/storage/aphrodite_images/' . $login_id . '/animated_gif', $var4);
            $insertFile4 = AnimatedGif::where(['provider_id' => $login_id])->update(['file4' => $var4, 'status' => 0, 'file4_status' => 0]);
        }
    }


    public function gif_submit_btn(Request $request)
    {
        $request->session()->forget('session_file1');
        $request->session()->forget('session_file2');
        $request->session()->forget('session_file3');
        $request->session()->forget('session_file4');

        $login_id = auth()->guard('provider')->id();
        $status = AnimatedGif::where(['provider_id' => $login_id])->update(['status' => $request->status, 'file_charge' => 'discharge']);
        return redirect()->back();
    }

    public function gif_paid_btn(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
        $t_points = DB::table('points_table')->where('provider_id', $login_id)->first();
        $provider = Provider::find($login_id);
        $fname = $provider->fname;
        return view('provider.gif_paid_update', compact('fname', 't_points'));
    }

    public function paid_charge_for_gif(Request $request)
    {
        $login_id = auth()->guard('provider')->id();

        $images = AnimatedGif::where(['provider_id' => $login_id])->first();
        $charge = $request->charge;
        if ($charge == 'charge') {
            $file1 = $images->file1;
            $file2 = $images->file2;
            $file3 = $images->file3;
            $file4 = $images->file4;
            if ($images->file1_status != 2) {
                Session::put(['session_file1' => $file1]);
            }
            if ($images->file2_status != 2) {
                Session::put(['session_file2' => $file2]);
            }
            if ($images->file3_status != 2) {
                Session::put(['session_file3' => $file3]);
            }
            if ($images->file4_status != 2) {
                Session::put(['session_file4' => $file4]);
            }

            $total_points = DB::table('points_table')->where(['provider_id' => $login_id])->first();
            // dd($total_points);
            $update_points = DB::table('points_table')->where(['provider_id' => $login_id])->update(['points' => $total_points->points - 20]);
            if ($update_points) {
                $insert_points = DB::table('points_history')->insert(
                    [
                        'provider_id' => $login_id, 'total_points' => $total_points->points - 20,
                        'description' => '20 points used to purchase photo update for Animated Gif Upgrade', 'deducted' => 20,
                    ]
                );
                if ($insert_points) {
                    $update = AnimatedGif::where(['provider_id' => $login_id])->update(['file_charge' => $charge, 'status' => 0, 'session_store' => 1]);
                    return redirect()->route('animated.uploads.images');
                }
            }
        } else {
            $update = AnimatedGif::where(['provider_id' => $login_id])->update(['file_charge' => $charge]);
            return redirect()->route('animated.uploads.images');
        }
    }

    public function gif_auto_renew_on_off()
    {
        $login_id = auth()->guard('provider')->id();
        $data = AnimatedGif::where('provider_id', $login_id)->first();
        // dd($data);
        return view('provider.gif_auto_renew_on_off', compact('data'));
    }

    public function ad_renew_on_off(Request $req)
    {
        // dd($req->all());
        $login_id = auth()->guard('provider')->id();
        if ($req->type == "vip") {
            $data = Provider::find($login_id);
            $type = $req->type;
            // dd($data,$type);
        } else {
            $data = DB::table('feature_ad')->where(['provider_id' => $login_id])->first();
            $type = "fea_ad";
            // dd($data,$type);
        }
        return view('provider.ad_auto_renew', compact('data', 'type'));
    }

    public function remove_gifimage_first_time(Request $request)
    {
        // dd($request->all());
        $login_id = auth()->guard('provider')->id();
        if (($request->image == 1) && ((Session::has('session_file1')))) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file1' => Session::get('session_file1'), 'file1_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 1) {

            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file1' => null]);
            return redirect()->back();
        }

        if (($request->image == 2) && ((Session::has('session_file2')))) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file2' => Session::get('session_file2'), 'file2_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 2) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file2' => null]);
            return redirect()->back();
        }

        if (($request->image == 3) && ((Session::has('session_file3')))) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file3' => Session::get('session_file3'), 'file3_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 3) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file3' => null]);
            return redirect()->back();
        }

        if (($request->image == 4) && ((Session::has('session_file4')))) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file4' => Session::get('session_file4'), 'file4_status' => 1]);
            return redirect()->back();
        } elseif ($request->image == 4) {
            $delete = AnimatedGif::where(['provider_id' => $login_id])->update(['file4' => null]);
            return redirect()->back();
        }
    }

    public function insert_auto_renew(Request $req)
    {
        // dd($req->all());
        $login_id = auth()->guard('provider')->id();
        $auto_renew = $req->auto;
        $update = AnimatedGif::where(['provider_id' => $login_id])->update(['auto_renew_on_off' => $auto_renew]);
        return redirect()->back();
        // dd($update);

    }
    public function insert_ad_auto_renew(Request $req)
    {
        // dd($req->all());
        $login_id = auth()->guard('provider')->id();
        $auto_renew = $req->auto;
        if ($req->type == "vip") {
            $update = Provider::where(['id' => $login_id])->update(['vip_auto_renew' => $auto_renew]);
        } else {
            $update = DB::table('feature_ad')->where(['provider_id' => $login_id])->update(['auto_renew' => $auto_renew]);
        }
        return redirect()->back();
    }

    public function top10_auto_renew()
    {
        $login_id = auth()->guard('provider')->id();
        $data = DB::table('top10_placement')->where(['provider_id' => $login_id])->first();
        return view('provider.top10_auto_renew', compact('data'));
    }

    public function insert_top10_auto_renew(Request $req)
    {
        $login_id = auth()->guard('provider')->id();
        $auto_renew = $req->auto;
        $update = DB::table('top10_placement')->where(['provider_id' => $login_id])->update(['auto_renew' => $auto_renew]);
        return redirect()->back();
    }
}
