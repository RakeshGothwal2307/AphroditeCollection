<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientProfile extends Model
{
    use HasFactory;
    protected $table = "client_profile";

    protected $fillable = [
        'client_id',
        'name',
        'ethnic',
        'birth_year',
        'twitter',
        'contact_method',
        'personality',
        'education',
        'employment',
        'intrests',
        'height',
        'body_type',
        'facial_hair',
        'tattoos',
        'genderqueer',
        'smoking',
        'cannabis',
        'alchol_consume',
        'recreational_drugs',
        'health_issue',
        'skin',
        'others',
        'amputee',
        'physical_issue',
        'overwieght',
        'dentist',
        'allergies',
        'partner_friend',
        'visit_length',
        'Lightning',
        'c_age',
        'music',
        'photo_video',
        'shower_access',
        'shower_prefrences',
        'c_personality',
        'c_body_type',
        'lotion_perfumes',
        'companion_clothing_choice',
        'companion_shoe_choice',
        'bio',
        'alchol',
        'client_review',
        'handle'
    ];
}
