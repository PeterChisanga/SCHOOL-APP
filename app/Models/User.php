<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Model;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'phone_number',
        'email',
        'school_id',
        'user_type',
        'password',
    ];

    // is_super_admin is deliberately NOT fillable: it can't be set from a form.
    protected $casts = [
        'is_super_admin' => 'boolean',
    ];

    /** Platform admin: sees every school, belongs to none. */
    public function isSuperAdmin(): bool {
        return (bool) $this->is_super_admin;
    }

    public function school() {
        return $this->belongsTo(School::class);
    }

    public function ownedSchool() {
        return $this->hasOne(School::class, 'owner_id');
    }

    public function teacher() {
        return $this->hasMany(Teacher::class);
    }

    public function isPremium() {
        return $this->school ? $this->school->isPremium() : false;
    }

    public function inventoryLogs()
    {
        return $this->hasMany(InventoryActivityLog::class);
    }
}

