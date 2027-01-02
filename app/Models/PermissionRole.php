<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PermissionRole extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['permissions'=>'array','is_active'=>'boolean'];
}
