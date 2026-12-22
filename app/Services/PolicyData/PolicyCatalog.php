<?php

namespace App\Services\PolicyData;

use App\Enums\InstrumentType;
use App\Enums\PolicyStatus;
use App\Models\ChangeEvent;
use App\Models\Control;
use App\Models\ControlEvidence;
use App\Models\Deadline;
use App\Models\Jurisdiction;
use App\Models\Obligation;
use App\Models\PolicyInstrument;
use App\Models\TaxonomyTerm;
use App\Support\ContentCache;
use App\Support\Seo;
use App\Support\SortKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Shared read queries and filter handling for the public site and API.
 */
class PolicyCatalog
{
    /** Sort choices for the obligations listing; the default keeps binding duties first, then category and title. */
    public const OBLIGATION_SORTS = ['binding' => 'Binding first, then category', 'title' => 'Title A to Z', 'category' => 'Category', 'jurisdiction' => 'Jurisdiction'];

    public const SORTS = ['binding' => 'Binding first, then title', 'updated' => 'Recently updated', 'effective' => 'Effective date', 'relevance' => 'Relevance', 'jurisdiction' => 'Jurisdiction'];

    /**
     * The explorer's default order. "Recently updated" opened the page on whichever
     * records an import last touched (a run of Indonesian strategies), which says
     * nothing about what matters; binding law first, then by title, does. The API
     * keeps "updated" as its default so existing clients see no change.
     */
    public const SITE_DEFAULT_SORT = 'binding';

    public const FILTER_KEYS = ['q', 'jurisdiction', 'region', 'status', 'type', 'sector', 'use_case', 'risk', 'actor', 'from', 'to', 'sort', 'category', 'binding'];

    public function filterOptions(): array
    {
        return ContentCache::remember('catalog.filter_options', 600, function () {
            $terms = TaxonomyTerm::orderBy('sort_order')->orderBy('name')->get()->groupBy('taxonomy');

            return [
                'jurisdictions' => Jurisdiction::published()->orderBy('name')->get(['slug', 'name', 'short_name', 'region']),
                'regions' => Jurisdiction::published()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region')->all(),
                'statuses' => PolicyStatus::cases(),
                'types' => InstrumentType::cases(),
                'sectors' => $terms->get('sector', collect()),
                'use_cases' => $terms->get('use_case', collect()),
                'risks' => $terms->get('risk_category', collect()),
                'actors' => $terms->get('actor', collect()),
                'categories' => $terms->get('obligation_category', collect()),
            ];
        });
    }

    /** @return array<string, mixed> sanitised filters from the request */
    public function filtersFromRequest(Request $request): array
    {
        $f = [];
        foreach (self::FILTER_KEYS as $key) {
            $value = $request->query($key);
            if (is_array($value)) {
                $value = implode(',', array_map('strval', $value));
            }
            $value = is_string($value) ? trim($value) : null;
            if ($value !== null && $value !== '') {
                $f[$key] = mb_substr($value, 0, 200);
            }
        }

        return $f;
    }

    public function policyQuery(array $filters, string $defaultSort = 'updated'): Builder
    {
        $q = PolicyInstrument::query()->published()->with(['jurisdiction', 'terms']);

        if (! empty($filters['q'])) {
            $q->search($filters['q']);
        }
        if (! empty($filters['jurisdiction'])) {
            $slugs = $this->list($filters['jurisdiction']);
            $q->whereHas('jurisdiction', fn ($j) => $j->whereIn('slug', $slugs));
        }
        if (! empty($filters['region'])) {
            $q->whereHas('jurisdiction', fn ($j) => $j->where('region', $filters['region']));
        }
        if (! empty($filters['status'])) {
            $q->whereIn('status', array_intersect($this->list($filters['status']), PolicyStatus::values()));
        }
        if (! empty($filters['type'])) {
            $q->whereIn('instrument_type', array_intersect($this->list($filters['type']), InstrumentType::values()));
        }
        if (! empty($filters['binding'])) {
            $q->where('is_binding', $filters['binding'] === 'yes');
        }
        foreach (['sector' => 'sector', 'use_case' => 'use_case', 'risk' => 'risk_category', 'actor' => 'actor'] as $key => $taxonomy) {
            if (! empty($filters[$key])) {
                $q->withTerm($taxonomy, $this->list($filters[$key]));
            }
        }
        if (! empty($filters['from']) && $this->isDate($filters['from'])) {
            $q->where(fn ($w) => $w->where('applies_from', '>=', $filters['from'])->orWhere('in_force_on', '>=', $filters['from']));
        }
        if (! empty($filters['to']) && $this->isDate($filters['to'])) {
            $q->where(fn ($w) => $w->where('applies_from', '<=', $filters['to'])->orWhere('in_force_on', '<=', $filters['to']));
        }

        $sort = $filters['sort'] ?? $defaultSort;
        // An undated record sorts last on both engines (PostgreSQL puts NULLs first in a
        // descending sort, SQLite last), and every order ends on the id, so ties (most rows
        // share the import's updated_at) never move between pages on PostgreSQL.
        match (array_key_exists($sort, self::SORTS) ? $sort : $defaultSort) {
            // Rows show the short title, so sort on what the reader sees (LOWER and COALESCE run on SQLite and PostgreSQL; LOWER so "NSW" files with "Nepal" on both).
            'binding' => $q->orderByDesc('is_binding')->orderByRaw(SortKey::lower('COALESCE(policy_instruments.short_title, policy_instruments.title)')),
            'effective' => $q->orderByRaw('CASE WHEN COALESCE(applies_from, in_force_on, adopted_on) IS NULL THEN 1 ELSE 0 END')->orderByRaw('COALESCE(applies_from, in_force_on, adopted_on) DESC'),
            'jurisdiction' => $q->join('jurisdictions as jsort', 'jsort.id', '=', 'policy_instruments.jurisdiction_id')->orderBy('jsort.name')->orderByRaw(SortKey::lower('COALESCE(policy_instruments.short_title, policy_instruments.title)'))->select('policy_instruments.*'),
            'relevance' => $q->orderByDesc('featured')->orderByDesc('is_binding')->orderByDesc('updated_at'),
            default => $q->orderByDesc('policy_instruments.updated_at'),
        };

        return $q->orderBy('policy_instruments.id');
    }

    public function obligationQuery(array $filters): Builder
    {
        $q = Obligation::query()->published()->with(['policyInstrument.jurisdiction', 'terms']);
        if (! empty($filters['q'])) {
            $q->search($filters['q']);
        }
        if (! empty($filters['category'])) {
            $q->whereIn('category', $this->list($filters['category']));
        }
        if (! empty($filters['binding'])) {
            $q->where('is_binding', $filters['binding'] === 'yes');
        }
        if (! empty($filters['jurisdiction'])) {
            $slugs = $this->list($filters['jurisdiction']);
            $q->whereHas('policyInstrument.jurisdiction', fn ($j) => $j->whereIn('slug', $slugs));
        }
        foreach (['sector' => 'sector', 'use_case' => 'use_case', 'actor' => 'actor'] as $key => $taxonomy) {
            if (! empty($filters[$key])) {
                $q->withTerm($taxonomy, $this->list($filters[$key]));
            }
        }

        $sort = array_key_exists($filters['sort'] ?? '', self::OBLIGATION_SORTS) ? $filters['sort'] : 'binding';
        // Every order ends on the id, so ties never move between pages.
        match ($sort) {
            'title' => $q->orderByRaw(SortKey::lower('obligations.title')),
            'category' => $q->orderBy('obligations.category')->orderByRaw(SortKey::lower('obligations.title')),
            'jurisdiction' => $q->join('policy_instruments as osort', 'osort.id', '=', 'obligations.policy_instrument_id')
                ->join('jurisdictions as jsort', 'jsort.id', '=', 'osort.jurisdiction_id')
                ->orderBy('jsort.name')->orderByRaw(SortKey::lower('obligations.title'))->select('obligations.*'),
            default => $q->orderByDesc('obligations.is_binding')->orderBy('obligations.category')->orderBy('obligations.title'),
        };

        return $q->orderBy('obligations.id');
    }

    public function latestChanges(int $limit = 6): Collection
    {
        return ChangeEvent::published()->with(['jurisdiction', 'policyInstrument'])->orderByDesc('occurred_on')->limit($limit)->get();
    }

    /**
     * The home page's updates: changes to the law only, never the site's own template
     * releases, with repeat entries for one instrument in the same week folded into the
     * newest of them. Each item carries `revisions`, the number of entries it stands for.
     */
    public function homeUpdates(int $limit = 6): Collection
    {
        return ChangeEvent::published()->regulatory()->with(['jurisdiction', 'policyInstrument'])
            ->orderByDesc('occurred_on')->orderByDesc('id')->limit($limit * 5)->get()
            ->groupBy(fn (ChangeEvent $c) => ($c->policy_instrument_id ? 'p'.$c->policy_instrument_id : 'c'.$c->id).'@'.$c->occurred_on->format('o-W'))
            ->map(fn (Collection $group) => $group->first()->setAttribute('revisions', $group->count()))
            ->values()->take($limit);
    }

    public function upcomingDeadlines(int $limit = 6, ?int $jurisdictionId = null): Collection
    {
        $q = Deadline::query()->with('policyInstrument.jurisdiction')
            ->whereHas('policyInstrument', fn ($p) => $p->published()->when($jurisdictionId, fn ($w) => $w->where('jurisdiction_id', $jurisdictionId)))
            ->where('deadline_status', 'scheduled')
            ->whereNotNull('due_on')
            ->where('due_on', '>=', now()->toDateString())
            ->orderBy('due_on');

        return $q->limit($limit)->get();
    }

    public function featuredJurisdictions(): Collection
    {
        return Jurisdiction::published()->where('featured', true)->withCount(['policyInstruments' => fn ($q) => $q->published()])->orderBy('name')->get();
    }

    public function stats(): array
    {
        $monthStart = now()->startOfMonth();

        return ContentCache::remember('catalog.stats.v2', 600, fn () => [
            'jurisdictions' => Jurisdiction::published()->count(),
            'policies' => PolicyInstrument::published()->count(),
            'obligations' => Obligation::published()->count(),
            'controls' => Control::published()->count(),
            'evidence_types' => ControlEvidence::whereHas('control', fn ($q) => $q->published())->distinct()->count('evidence_type'),
            'changes' => ChangeEvent::published()->count(),
            'verified' => PolicyInstrument::published()->where('review_status', 'verified')->count(),
            'sourced' => PolicyInstrument::published()->whereNotNull('official_source_url')->where('official_source_url', '!=', '')->count(),
            // One date for "last updated" everywhere: the corpus's content date, the same
            // value as the Dataset's dateModified (Seo::corpusModified), so the home page,
            // its feed, /open-data and the JSON-LD cannot disagree.
            'last_updated' => Seo::corpusModified()?->toAtomString(),
            // Records first published this calendar month, per tile of the stats row.
            'new_this_month' => [
                'jurisdictions' => Jurisdiction::published()->where('published_at', '>=', $monthStart)->count(),
                'policies' => PolicyInstrument::published()->where('published_at', '>=', $monthStart)->count(),
                'obligations' => Obligation::published()->where('published_at', '>=', $monthStart)->count(),
                'controls' => Control::published()->where('published_at', '>=', $monthStart)->count(),
                // An evidence type is new when no control published before this month used it.
                'evidence_types' => ControlEvidence::whereHas('control', fn ($q) => $q->published())->distinct()->count('evidence_type')
                    - ControlEvidence::whereHas('control', fn ($q) => $q->published()->where('published_at', '<', $monthStart))->distinct()->count('evidence_type'),
            ],
        ]);
    }

    /**
     * Indexation rule for filtered listing URLs: only a bare listing, or a single
     * status or category filter naming a value that exists, is indexable.
     * Everything else (search, multi-filter, sort, date ranges, a value that
     * matches nothing) is noindex,follow.
     *
     * A single jurisdiction is not indexable: its country page lists every
     * instrument this listing would, with the answer and sources around them,
     * and two addresses for one question compete with each other. The listing
     * is still served, linked and crawlable.
     */
    public function isIndexableFilterSet(array $filters): bool
    {
        $keys = array_keys(array_filter($filters, fn ($v) => $v !== null && $v !== ''));
        if ($keys === []) {
            return true;
        }

        return count($keys) === 1 && in_array($keys[0], self::INDEXABLE_FILTERS, true)
            && ! str_contains((string) $filters[$keys[0]], ',')
            && $this->isKnownValue($keys[0], (string) $filters[$keys[0]]);
    }

    /** The single filters that may give an indexable listing. */
    public const INDEXABLE_FILTERS = ['status', 'category'];

    /** Whether a filter value names something that exists, so a typo or a stale link is not offered as a page. */
    public function isKnownValue(string $key, string $value): bool
    {
        return match ($key) {
            'status' => PolicyStatus::tryFrom($value) !== null,
            'category' => $this->filterOptions()['categories']->contains('slug', $value),
            'jurisdiction' => $this->filterOptions()['jurisdictions']->contains('slug', $value),
            default => false,
        };
    }

    /** Canonical URL for a listing: strips non-indexable parameters. */
    public function canonicalFor(string $base, array $filters): string
    {
        if ($this->isIndexableFilterSet($filters)) {
            $keep = array_intersect_key($filters, array_flip(self::INDEXABLE_FILTERS));

            return $keep ? $base.'?'.http_build_query($keep) : $base;
        }

        return $base;
    }

    /** Which filters each listing offers, with the taxonomy behind each term filter. */
    private const FACETS = [
        'policies' => ['jurisdiction' => null, 'region' => null, 'status' => null, 'type' => null, 'risk' => 'risk_category', 'sector' => 'sector', 'use_case' => 'use_case', 'actor' => 'actor', 'binding' => null],
        'obligations' => ['jurisdiction' => null, 'category' => null, 'sector' => 'sector', 'use_case' => 'use_case', 'actor' => 'actor', 'binding' => null],
    ];

    /**
     * For each filter, how many results each of its values would give alongside the
     * other filters already chosen (the filter itself left out, so its own options do
     * not all collapse to the one picked). Keyed facet => value => count.
     *
     * @return array<string, array<string, int>>
     */
    public function facetCounts(array $filters, string $mode): array
    {
        $policies = $mode === 'policies';
        $model = $policies ? new PolicyInstrument : new Obligation;
        $table = $model->getTable();
        $out = [];

        foreach (self::FACETS[$mode] as $facet => $taxonomy) {
            $others = array_diff_key($filters, [$facet => true, 'sort' => true]);
            $query = ($policies ? $this->policyQuery($others) : $this->obligationQuery($others))->reorder()->setEagerLoads([]);
            $ids = $query->pluck($table.'.id');

            $out[$facet] = match (true) {
                $taxonomy !== null => DB::table('taxonomy_assignments')->join('taxonomy_terms', 'taxonomy_terms.id', '=', 'taxonomy_assignments.taxonomy_term_id')
                    ->where('assignable_type', $model->getMorphClass())->whereIn('assignable_id', $ids)->where('taxonomy_terms.taxonomy', $taxonomy)
                    ->groupBy('taxonomy_terms.slug')->selectRaw('taxonomy_terms.slug as k, COUNT(DISTINCT assignable_id) as n')->pluck('n', 'k'),
                $facet === 'jurisdiction' || $facet === 'region' => $policies
                    ? DB::table($table)->join('jurisdictions', 'jurisdictions.id', '=', $table.'.jurisdiction_id')->whereIn($table.'.id', $ids)
                        ->groupBy('jurisdictions.'.($facet === 'region' ? 'region' : 'slug'))->selectRaw('jurisdictions.'.($facet === 'region' ? 'region' : 'slug').' as k, COUNT(*) as n')->pluck('n', 'k')
                    : DB::table($table)->join('policy_instruments', 'policy_instruments.id', '=', $table.'.policy_instrument_id')->join('jurisdictions', 'jurisdictions.id', '=', 'policy_instruments.jurisdiction_id')
                        ->whereIn($table.'.id', $ids)->groupBy('jurisdictions.slug')->selectRaw('jurisdictions.slug as k, COUNT(*) as n')->pluck('n', 'k'),
                $facet === 'binding' => DB::table($table)->whereIn('id', $ids)->groupBy('is_binding')->selectRaw('is_binding as k, COUNT(*) as n')->pluck('n', 'k')
                    ->mapWithKeys(fn ($n, $k) => [((bool) $k) ? 'yes' : 'no' => $n]),
                default => DB::table($table)->whereIn('id', $ids)->groupBy(['status' => 'status', 'type' => 'instrument_type', 'category' => 'category'][$facet])
                    ->selectRaw(['status' => 'status', 'type' => 'instrument_type', 'category' => 'category'][$facet].' as k, COUNT(*) as n')->pluck('n', 'k'),
            };
            $out[$facet] = collect($out[$facet])->map(fn ($n) => (int) $n)->all();
        }

        return $out;
    }

    /**
     * The filters in force, one entry per chosen value, each with a human label and the
     * URL that removes just that value. Keyword and dates are included; sort is not a filter.
     *
     * @return list<array{key:string, label:string, value:string, remove:string}>
     */
    public function activeFilters(array $filters, array $options, Request $request): array
    {
        $names = [
            'jurisdiction' => $options['jurisdictions']->pluck('name', 'slug'),
            'status' => collect(PolicyStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]),
            'type' => collect(InstrumentType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]),
            'risk' => $options['risks']->pluck('name', 'slug'),
            'sector' => $options['sectors']->pluck('name', 'slug'),
            'use_case' => $options['use_cases']->pluck('name', 'slug'),
            'actor' => $options['actors']->pluck('name', 'slug'),
            'category' => $options['categories']->pluck('name', 'slug'),
            'binding' => collect(['yes' => 'Legal requirements only', 'no' => 'Voluntary guidance only']),
        ];
        $labels = ['q' => 'Keyword', 'jurisdiction' => 'Jurisdiction', 'region' => 'Region', 'status' => 'Status', 'type' => 'Type', 'risk' => 'Risk', 'sector' => 'Sector',
            'use_case' => 'Use case', 'actor' => 'Actor', 'category' => 'Category', 'binding' => 'Binding', 'from' => 'Effective from', 'to' => 'Effective to'];

        $chips = [];
        foreach (array_diff_key($filters, ['sort' => true]) as $key => $value) {
            $values = in_array($key, ['q', 'from', 'to', 'region'], true) ? [$value] : $this->list($value);
            foreach ($values as $v) {
                $rest = implode(',', array_diff($values, [$v]));
                $chips[] = [
                    'key' => $key,
                    'label' => $labels[$key] ?? ucfirst(str_replace('_', ' ', $key)),
                    'value' => $key === 'q' ? '“'.$v.'”' : (string) (($names[$key] ?? collect())->get($v) ?? $v),
                    'remove' => $request->fullUrlWithQuery([$key => $rest === '' ? null : $rest, 'page' => null]),
                ];
            }
        }

        return $chips;
    }

    private function list(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    private function isDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value);
    }
}
