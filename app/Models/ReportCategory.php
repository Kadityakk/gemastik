<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCategory extends Model
{
    public function agency()
    {
        return $this->belongsTo(Agency::class, 'default_agency_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'category_id');
    }
}
