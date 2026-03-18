<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class UserManual extends Authenticatable
{
    use HasFactory, Notifiable;
    
    protected $table = 'tbl_user';
    protected $primaryKey = 'user_id';
    public $timestamps = false;

    protected $fillable = [
        'email',
        'password',
        'user_type'
    ];

    protected $hidden = [
        'password',
    ];

    // Relationship
    public function penitip()
    {
        return $this->hasOne(Penitip::class, 'user_id');
    }

    public function penjual()
    {
        return $this->hasOne(Penjual::class, 'user_id');
    }
}
