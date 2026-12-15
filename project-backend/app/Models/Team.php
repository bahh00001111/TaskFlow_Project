<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'owner_id',
    ];

    // ម្ចាស់ Team (Owner)
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // សមាជិកទាំងអស់ក្នុង Team (រួមទាំង pivot role និង timestamps)
    public function members()
    {
        return $this->belongsToMany(User::class, 'teams_user', 'team_id', 'user_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    // Projects ដែលស្ថិតក្រោម Team នេះ
    public function projects()
    {
        return $this->hasMany(Project::class, 'team_id');
    }
}