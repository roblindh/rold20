<?php
declare(strict_types=1);

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;

class RefSpell extends Model
{
    protected $table = 'ref_spells';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];
}
