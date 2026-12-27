<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterDokumen extends Model
{
    use SoftDeletes;

    protected $table = 'master_dokumen';

    public $timestamps = false;

    protected $guarded = [];
}
