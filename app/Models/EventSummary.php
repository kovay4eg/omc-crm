<?php

namespace App\Models;

use App\Models\Concerns\DeletesMediaFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventSummary extends Model
{
    use DeletesMediaFiles;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'event_id',
        'summary',
        'status',
        'user_id',
        'published_at',
        'smm_title',
        'smm_description',
        'smm_image',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(EventSummaryImage::class)
            ->orderBy('sort_order');
    }

    public function firstGalleryImage(): HasOne
    {
        return $this->hasOne(EventSummaryImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(EventSummaryHistory::class)
            ->latest();
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->whereHas('event', fn (Builder $event): Builder => $event->eligibleForPublicSummary());
    }

    public function isPubliclyVisible(): bool
    {
        return $this->isPublished() && $this->event?->isEligibleForPublicSummary() === true;
    }

    protected function mediaFields(): array
    {
        return ['smm_image'];
    }

    protected function mediaImageProfile(string $field): array
    {
        return ['max_width' => 1200, 'max_height' => 1200, 'quality' => 86];
    }
}
