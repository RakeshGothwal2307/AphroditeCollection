<?php

namespace App\Http\Controllers\agent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{Event, Agent,Provider};

class FullCalenderController extends Controller
{
  public function index(Request $request)
  {
    $login_id = auth()->guard('agent')->id();

    if ($request->ajax()) {
      $selectedId = $request->query('id');

      if ($selectedId === 'agent') {
        // dd('ok');
        $data = Event::whereDate('start', '>=', $request->start)
          ->whereDate('end', '<=', $request->end)
          ->where([
            'agent_id' => $login_id,
            'type' => 'agent'
          ])
          ->get(['id', 'title', 'start', 'end', 'color']);
      } else {
        // dd('oks');
        $data = Event::whereDate('start', '>=', $request->start)
          ->whereDate('end', '<=', $request->end)
          ->where([
            'provider_id' => $selectedId,
            'type' => 'provider'
          ])
          ->get(['id', 'title', 'start', 'end', 'color']);
      }
      // dd($data);

      return response()->json($data);
    }

    $agent = Agent::find($login_id);
    $providers = Provider::where(['agent_id'=>$login_id,'visibility_ad'=>0])->get();
    $data = Event::where(['agent_id' => $login_id, 'type' => 'provider'])->get();

    return view('agent.fullcalender', compact('data', 'agent','providers'));
  }

  public function ajax(Request $request)
  {
    $login_id = auth()->guard('agent')->id();

    switch ($request->type) {
      case 'add':
        $event = Event::create([
          'agent_id' => $request->id === 'agent' ? $login_id : null,
          'provider_id' => $request->id !== 'agent' ? $request->id : null,
          'title' => $request->title,
          'start' => $request->start,
          'end' => $request->end,
          'color' => $request->color,
          'type' => $request->id === 'agent' ? 'agent' : 'provider'
        ]);
        return response()->json($event);

      case 'delete':
        $event = Event::find($request->id);
        if ($event) {
          $event->delete();
          return response()->json(['success' => true]);
        } else {
          return response()->json(['error' => 'Event not found.'], 404);
        }

      default:
        return response()->json(['error' => 'Invalid operation.'], 400);
    }
  }

}