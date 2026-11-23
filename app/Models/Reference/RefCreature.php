<?php
declare(strict_types=1);

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;

class RefCreature extends Model
{
    protected $table = 'ref_creatures';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];
}
