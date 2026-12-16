<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NoticePeriod extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'days',
        'status',
    ];

    protected $casts = [
        'days' => 'integer',
        'status' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function scopeInactive($query)
    {
        return $query->where('status', 0);
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }

    public function toggleStatus(): bool
    {
        $this->status = $this->status === 1 ? 0 : 1;

        return $this->save();
    }
}
