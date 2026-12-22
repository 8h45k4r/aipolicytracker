<?php

namespace App\Models;

use App\Enums\ImpactLevel;
use App\Enums\PolicyStatus;
use App\Models\Concerns\HasSourceQuality;
use App\Services\Changes\Significance;
use App\Services\Templates\TemplateCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class ChangeEvent extends Model
{
    use HasSourceQuality;

    /**
     * Change entries recording a new version of one of this site's own templates
     * carry this slug prefix. They are site updates, not regulatory news: their
     * "source" is the template page here, not an official publication.
     */
    public const SITE_UPDATE_PREFIX = 'template-';

    protected $guarded = [];

    /** Whether this entry records a change to the site's own material rather than to the law. */
    public function isSiteUpdate(): bool
    {
        return str_starts_with((string) $this->slug, self::SITE_UPDATE_PREFIX);
    }

    /**
     * The template a site update announces ("template-ai-impact-assessment-v3" is version 3
     * of ai-impact-assessment), or null when the slug names no template in the catalogue.
     */
    public function templateSlug(): ?string
    {
        if (! $this->isSiteUpdate() || ! preg_match('/^'.preg_quote(self::SITE_UPDATE_PREFIX, '/').'(.+?)-v\d+$/', (string) $this->slug, $m)) {
            return null;
        }

        return TemplateCatalog::find($m[1]) ? $m[1] : null;
    }

    /** Entries about the law: everything that is not a site update. */
    public function scopeRegulatory($query)
    {
        return $query->where('slug', 'not like', self::SITE_UPDATE_PREFIX.'%');
    }

    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
            'first_published_at' => 'datetime',
            'source_document_date' => 'date',
            'last_checked_at' => 'datetime',
            'last_verified_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /**
     * When this entry first appeared on the site. Set once, here, and never by
     * the importer (which rewrites published_at on every run), so a news feed
     * can say when a story was published rather than when the data was loaded.
     */
    protected static function booted(): void
    {
        // Stamped when the entry is first saved as published, not when the row is created:
        // a change imported unpublished and published a week later is news that week,
        // for the news sitemap and the X posting window alike.
        static::saving(function (self $change) {
            if ($change->first_published_at === null && $change->published_at !== null) {
                // A publication scheduled for later counts from the day it goes out.
                $change->first_published_at = $change->published_at->isFuture() ? $change->published_at : now();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** How much this change matters, 0–100, by the published rule (Significance). */
    public function significance(): int
    {
        return Significance::forChange($this);
    }

    /**
     * The title as a headline that stands on its own: where, which instrument, what
     * happened. Recorded titles are written to sit under the record ("Ver1.2
     * published"); in a list of every jurisdiction that says nothing, so the place
     * and the instrument are put in front when the title does not already name them.
     */
    public function headline(): string
    {
        $title = trim((string) $this->title);
        $names = fn (?string $text, ?string $what) => $what !== null && $what !== '' && $text !== null && mb_stripos($text, $what) !== false;
        $places = array_filter([$this->jurisdiction?->short_name, $this->jurisdiction?->name]);
        $namesPlace = fn (?string $text) => collect($places)->contains(fn ($p) => $names($text, $p));
        if ($places === [] || $namesPlace($title)) {
            return $title;
        }
        $place = $this->jurisdiction->short_name ?: $this->jurisdiction->name;
        $instrument = $this->policyInstrument ? ($this->policyInstrument->short_title ?: $this->policyInstrument->title) : null;
        $subject = match (true) {
            $instrument === null, $names($title, $instrument) => $place,
            $namesPlace($instrument) => $instrument,
            default => $place.' '.$instrument,
        };

        return $subject.': '.$title;
    }

    /** The permanent address of this change: what a feed, a digest and a citation point at. */
    public function url(): string
    {
        return route('changes.show', $this->slug);
    }

    public function jurisdiction(): BelongsTo
    {
        return $this->belongsTo(Jurisdiction::class);
    }

    public function policyInstrument(): BelongsTo
    {
        return $this->belongsTo(PolicyInstrument::class);
    }

    public function impactEnum(): ImpactLevel
    {
        return ImpactLevel::tryFrom((string) $this->impact_level) ?? ImpactLevel::Routine;
    }

    public function statusAfterEnum(): ?PolicyStatus
    {
        return $this->status_after ? PolicyStatus::tryFrom($this->status_after) : null;
    }

    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], mb_strtolower($term)).'%';

        return $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(change_events.title) LIKE ? ESCAPE ?', [$like, '\\'])
                ->orWhereRaw('LOWER(change_events.what_changed) LIKE ? ESCAPE ?', [$like, '\\']);
        });
    }

    /**
     * Distinct years (newest first) of published change events.
     * Computed in PHP so it works on PostgreSQL, MySQL and SQLite alike
     * (substr() on a DATE column is not portable).
     *
     * @return array<int, string>
     */
    public static function publishedYears(): array
    {
        return static::published()
            ->pluck('occurred_on')
            ->map(fn ($d) => substr((string) $d, 0, 4))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * "YYYY-MM" => ['count' => n, 'modified' => latest updated_at], newest first,
     * for the month archive. Computed in PHP for the same reason as the years.
     *
     * @return Collection<string, array{count:int, modified:mixed}>
     */
    public static function publishedMonths(bool $regulatoryOnly = false): Collection
    {
        return static::published()
            ->when($regulatoryOnly, fn ($q) => $q->regulatory())
            ->get(['occurred_on', 'updated_at'])
            ->groupBy(fn ($e) => substr((string) $e->occurred_on, 0, 7))
            ->map(fn ($group) => ['count' => $group->count(), 'modified' => $group->max('updated_at')])
            ->sortKeysDesc();
    }

    /**
     * Year => latest updated_at among published change events in that year.
     *
     * @return Collection<string, mixed>
     */
    public static function publishedYearsLastModified(): Collection
    {
        return static::published()
            ->get(['occurred_on', 'updated_at'])
            ->groupBy(fn ($e) => substr((string) $e->occurred_on, 0, 4))
            ->map(fn ($group) => $group->max('updated_at'))
            ->sortKeysDesc();
    }
}
