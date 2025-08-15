<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Client;
use App\Models\Provider;


class PointController extends Controller
{
    public function clientPoints()
    {
        $data = DB::table('client_points_table')->get();

        return view('admin.points.client_point', compact('data'));
    }
    public function providerPoints()
    {
        $data = DB::table('points_table')->get();
        return view('admin.points.provider_point', compact('data'));
    }

    public function agentPoints()
    {
        $data = DB::table('agent_points_table')->get();

        return view('admin.points.agent_point', compact('data'));
    }
    public function clientPointsUpdate(Request $request)
    {
        $point = DB::table('client_points_table')->where('id', $request->id)->where('client_id', $request->client_id)->update(['points'=>$request->point]);
        return back()->with('flash-success', 'You Have Successfully Updated Point.');
    }

    public function agentPointsUpdate(Request $request)
    {
        // dd($request->all());
        $point = DB::table('agent_points_table')->where('id', $request->id)->where('agent_id', $request->client_id)->update(['points'=>$request->point]);
        return back()->with('flash-success', 'You Have Successfully Updated Point.');
    }

    public function providerPointsUpdate(Request $request)
    {
        $point = DB::table('points_table')->where('id', $request->id)->where('provider_id', $request->provider_id)->update(['points'=>$request->point]);

        return back()->with('flash-success', 'You Have Successfully Updated Point.');
        
    }
}
