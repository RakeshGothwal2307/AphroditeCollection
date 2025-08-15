<?php

namespace App\Http\Controllers;

use App\Models\EscortRegister;
use Illuminate\Http\Request;

class EscortRegisterController extends Controller
{
   
    public function terms_condition()
    {
        return view('terms-and-conditions');
    }

       public function privacy_policy()
    {
        return view('privacy-policy');
        
    }
    
    public function exemption_2257()
    {
        return view('exemption-2257');
        
    }

    
}
