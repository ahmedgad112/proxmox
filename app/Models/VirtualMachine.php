<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VirtualMachine extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'vmid',
        'name',
        'node',
        'status',
        'cpu',
        'cpu_usage_pct',
        'ram',
        'ram_usage_pct',
        'disk',
        'type',
        'user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vmid' => 'integer',
            'cpu' => 'integer',
            'cpu_usage_pct' => 'integer',
            'ram' => 'integer',
            'ram_usage_pct' => 'integer',
            'disk' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
