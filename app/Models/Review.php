<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['smartphone_id', 'user_id', 'rating', 'body'];

    public function smartphone()
    {
        return $this->belongsTo(Smartphone::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
