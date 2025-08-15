<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{ClientInvite,Client,Provider,Country,State,City,ProviderInvite};
use Illuminate\Support\Facades\DB;
class InviteController extends Controller
{
    public function admin_client_invite(){
        $data = ClientInvite::with('client_data')->where('type','client')->orderBy('id','DESC')->get();
        $data1 = ClientInvite::with('client_data')->where('type','provider')->orderBy('id','DESC')->get();

        return view('admin.invite.client-invite',compact('data','data1'));
    }

    public function provider_invite_client(){
        $data = ProviderInvite::with('provider_data')->where('type','client')->orderBy('id','DESC')->get();
        $data1 = ProviderInvite::with('provider_data')->where('type','provider')->orderBy('id','DESC')->get();

        return view('admin.invite.provider_invation',compact('data','data1'));
    }
}
