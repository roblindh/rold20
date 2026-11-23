<?php
declare(strict_types=1);

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;

class RefAction extends Model
{
    protected $table = 'ref_actions';
    protected $primaryKey = 'ID';
    public $timestamps = false;
    protected $guarded = [];
}
