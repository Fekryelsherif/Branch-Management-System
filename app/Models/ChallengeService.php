<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChallengeService extends Model
{
    use HasFactory;

    protected $table = 'challenge_services';

    protected $fillable = ['challenge_id', 'service_id', 'target_quantity'];

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }


}
