<?php

namespace App\Models;

use Database\Factories\TemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Template extends Model
{
    /** @use HasFactory<TemplateFactory> */
    use HasFactory;

    /** Màu tô hình áo minh hoạ khi mẫu chưa có nhóm màu (lime của shop). */
    public const string FALLBACK_COLOR = '#97FB57';

    protected $fillable = ['sport_id', 'name', 'image_path', 'back_image_path', 'gallery_paths', 'color_groups', 'is_active', 'sort_order'];

    protected $casts = [
        'is_active' => 'boolean',
        'gallery_paths' => 'array',
        // Mảng giá trị ColorGroup (tên màu CSS), vd. ["red", "black"].
        'color_groups' => 'array',
    ];

    /**
     * Màu tô hình áo minh hoạ: nhóm màu đầu tiên (tên màu CSS), chưa có nhóm thì dùng màu mặc định.
     */
    public function displayColor(): string
    {
        return $this->color_groups[0] ?? self::FALLBACK_COLOR;
    }

    /** @return BelongsTo<Sport, $this> */
    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }
}
