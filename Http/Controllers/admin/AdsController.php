<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AnimatedGif;
use Illuminate\Support\Facades\DB;


class AdsController extends Controller
{
    public function get_visiting_ad()
    {
        $data = DB::table('visiting_ad')
            ->join('providers', 'visiting_ad.provider_id', '=', 'providers.id')
            ->select('visiting_ad.*', 'providers.fname')->get();
        return view('admin.ads.visiting_ad_list', compact('data'));
    }
    public function get_feature_ad()
    {
        $data = DB::table('feature_ad')
            ->join('providers', 'feature_ad.provider_id', '=', 'providers.id')
            ->select('feature_ad.*', 'providers.fname')->get();
        return view('admin.ads.feature_ad_list', compact('data'));
    }

    public function delete_visiting_ad($id)
    {

        $delete = DB::table('visiting_ad')->where(['id' => $id])->delete();
        return back()->with('message', 'ad successfully deleted');
    }

    public function delete_feature_ad($id)
    {
        $delete = DB::table('feature_ad')->where(['id' => $id])->delete();
        return back()->with('message', 'ad successfully deleted');
    }
}
