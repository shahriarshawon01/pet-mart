<?php

namespace App\Modules\Matrimony\Models;

use Illuminate\Database\Eloquent\Model;

/** Admin-defined lifestyle / religious question shown in the profile wizard. */
class Question extends Model
{
    protected $table = 'mat_questions';

    protected $fillable = ['section', 'key', 'label', 'label_bn', 'type', 'options', 'is_required', 'is_active', 'sort_order'];

    protected $casts = ['options' => 'array', 'is_required' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
}
