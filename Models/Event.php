<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array

     */
    protected $table = 'calendar_provider';
    protected $fillable = [
        'provider_id','agent_id','title', 'start', 'end','color','type'
    ];
    public function scopeSdate($query, $date)
    {
        return $query->where('start', '>=', $date);
    }
}
