<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['bg_type', 'bg_value', 'screen_width', 'screen_height', 'qr_size', 'font_family', 'font_size_min', 'font_size_max', 'auto_delete_minutes', 'speed_duration', 'custom_font_path'];
}
