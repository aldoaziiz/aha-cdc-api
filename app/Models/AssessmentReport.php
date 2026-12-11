<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentReport extends Model
{
    protected $fillable = [
        'child_id',
        'assessor_id',
        'created_by',
        'assessment_date',
        'assessment_type',
        'child_snapshot',
        'assessor_name_snapshot',
        'objective',
        'findings',
        'strengths',
        'support_areas',
        'conclusion',
        'recommendations',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'child_snapshot' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function assessor()
    {
        return $this->belongsTo(Staff::class, 'assessor_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
