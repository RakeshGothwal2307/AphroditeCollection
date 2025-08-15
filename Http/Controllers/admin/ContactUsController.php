<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{ProviderSupport,ClientSupport};
use Illuminate\Support\Facades\DB;
class ContactUsController extends Controller
{
    public function admin_contact_us_client(){
        $client_data = ClientSupport::with('client_data')->get();
        return view('admin.contact_us.contact-us-client',compact('client_data'));
    }

    public function admin_contact_us_provider(){
        $provider_data = ProviderSupport::with('provider_data')->get();
        return view('admin.contact_us.contact-us-provider',compact('provider_data'));
    }
    
}
