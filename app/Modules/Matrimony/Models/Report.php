<?php

namespace App\Modules\Matrimony\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $table = 'mat_reports';

    protected $fillable = ['reporter_profile_id', 'target_profile_id', 'reason_id', 'note', 'status', 'admin_note', 'handled_by', 'handled_at'];

    protected $casts = ['handled_at' => 'datetime'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'reporter_profile_id');
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'target_profile_id');
    }

    public function reason(): BelongsTo
    {
        return $this->belongsTo(ReportReason::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
