<?php

namespace App\Http\Controllers\provider;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Session;


use App\Models\{Provider, Client, Review, State};
use App\Models\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class ReviewProviderController extends Controller
{

    public function review_preview_provider(Request $request)
    {
        // dd('ok');
        $rev_id = $request->id;
        $review = Review::with('review_client', 'review_provider', 'revCities')->find($rev_id);
        $client = Provider::find(auth()->guard('provider')->id());
        return view('provider.review-preview', compact('review', 'client'));
    }
}
