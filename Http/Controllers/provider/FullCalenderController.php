<?php
  
  namespace App\Http\Controllers\provider;
  use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Event;
  
class FullCalenderController extends Controller
{
    public function index(Request $request)
    {    
      // dd($request->ajax());
      $login_id = auth()->guard('provider')->id();
      if($request->ajax()) {
        $data = Event::whereDate('start', '>=', $request->start)
        ->whereDate('end',   '<=', $request->end)->where(['provider_id'=>$login_id])
        ->get(['id', 'title', 'start', 'end','color']);
        return response()->json($data);
      }
        return view('provider.fullcalender');
    }
 
    public function ajax(Request $request)
    {
        $login_id = auth()->guard('provider')->id();
 
        switch ($request->type) {
           case 'add':
              $event = Event::create([
                    'provider_id' => $login_id,
                  'title' => $request->title,
                  'start' => $request->start,
                  'end' => $request->end,
                  'color' => $request->color,
              ]);
 
              return response()->json($event);
             break;
  
           case 'update':
              $event = Event::find($request->id)->update([
                'provider_id' => $login_id,
                  'title' => $request->title,
                  'start' => $request->start,
                  'end' => $request->end,
                  'color' => $request->color,
              ]);
 
              return response()->json($event);
             break;
  
           case 'delete':
              $event = Event::find($request->id)->delete();
  
              return response()->json($event);
             break;
             
           default:

             break;
        }
    }
}