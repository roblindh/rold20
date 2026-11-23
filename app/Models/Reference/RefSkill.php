<?php
declare(strict_types=1);

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;

class RefSkill extends Model
{
    protected $table = 'ref_skills';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];
}
