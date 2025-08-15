<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


class Payment extends Model
{
    use HasFactory;
    protected $table = "payment";


    protected $fillable = [
        'client_id',
        'descp',
        'transaction_id',
        'amount',
        'points',
        'email',
        'mobile',
        'type',
    ];

    public static function getColumnTotals()
    {
        return self::where(['client_id' => auth()->guard('member')->id(), 'type' => 'client'])
            ->select(DB::raw('SUM(points) as point, SUM(amount) as amounts'))
            ->first();
    }

    public static function getColumnTotalsprovider()
    {
        return self::where(['client_id' => auth()->guard('provider')->id(), 'type' => 'provider'])
            ->select(DB::raw('SUM(points) as point, SUM(amount) as amounts'))
            ->first();
    }
}
