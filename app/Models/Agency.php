<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agency extends Model
{
    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function categories()
    {
        return $this->hasMany(ReportCategory::class, 'default_agency_id');
    }
}
