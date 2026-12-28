<?php

namespace App\Domain\Search;

use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;

/** The one query behind browsing, searching, suggestions and alerts. */
class ListingSearch
{
    /** True when the last text search had to do without the search service. */
    public bool $degraded = false;

    public function __construct(private SearchIndex $index) {}

    /** @return Builder<Profile> only publicly visible listings, filtered and ordered */
    public function query(Criteria $criteria): Builder
    {
        $query = Profile::query()->visibleToPublic();
        $this->filter($query, $criteria);
        $ranked = null;
        $this->degraded = false;

        if ($criteria->text !== '') {
            $ranked = $this->index->match($criteria->text, $criteria->country?->id);

            if ($ranked === null) {
                $this->degraded = true;
                $this->plainMatch($query, $criteria->text);
            } else {
                $query->whereIn('profiles.id', $ranked);
            }
        }

        if ($criteria->sort !== 'newest' && $criteria->country) {
            $lowest = '(select min(amount_minor) from rates where rates.profile_id = profiles.id and rates.currency_code = ?)';
            $query->orderByRaw($lowest.($criteria->sort === 'price_low' ? ' asc' : ' desc').' nulls last', [$criteria->country->currency_code]);
        } elseif ($ranked) {
            $query->orderByRaw('array_position(?::uuid[], profiles.id)', ['{'.implode(',', $ranked).'}']);
        } elseif ($criteria->country && $criteria->text === '') {
            self::featuredFirst($query);
        }

        return $query->latest('profiles.published_at')->latest('profiles.id');
    }

    /**
     * Higher tiers first. Within a tier the order changes daily, so nobody is always on top.
     * Ranks are only comparable inside one country.
     *
     * @param  Builder<Profile>  $query
     */
    public static function featuredFirst(Builder $query): void
    {
        $rank = '(select t.rank from tier_assignments a join listing_tiers t on t.id = a.tier_id
            where a.profile_id = profiles.id and a.cancelled_at is null and a.starts_at <= ? and a.ends_at > ? and t.enabled
            order by a.starts_at desc limit 1)';
        $now = [now(), now()];

        $query->orderByRaw($rank.' desc nulls last', $now)
            ->orderByRaw('case when '.$rank.' is not null then md5(profiles.id::text || ?) end', [...$now, today()->toDateString()]);
    }

    /** @param Builder<Profile> $query */
    private function filter(Builder $query, Criteria $criteria): void
    {
        if ($criteria->type) {
            $criteria->type === 'agency' ? $query->whereNotNull('profiles.agency_id') : $query->whereNull('profiles.agency_id');
        }

        if ($criteria->since) {
            $query->where('profiles.published_at', '>=', now()->subDays($criteria->since));
        }

        if ($criteria->online) {
            $query->online();
        }

        if (! $country = $criteria->country) {
            return;
        }

        $query->where('profiles.country_id', $country->id);

        if ($criteria->region) {
            $query->whereHas('cities', fn (Builder $c) => $c->where('cities.region_id', $criteria->region->id));
        }

        if ($criteria->city) {
            $query->whereHas('cities', fn (Builder $c) => $c->where('cities.id', $criteria->city->id));
        }

        if ($criteria->category) {
            $query->whereHas('services', fn (Builder $s) => $s->where('enabled', true)
                ->whereHas('category', fn (Builder $c) => $c->where('slug', $criteria->category)->where('enabled', true)));
        }

        if ($criteria->gender) {
            $query->whereHas('gender', fn (Builder $g) => $g->where('slug', $criteria->gender));
        }

        if ($criteria->priceMin || $criteria->priceMax) {
            $query->whereHas('rates', fn (Builder $rate) => $rate->where('currency_code', $country->currency_code)
                ->when($criteria->priceMin, fn (Builder $r) => $r->where('amount_minor', '>=', $criteria->priceMin))
                ->when($criteria->priceMax, fn (Builder $r) => $r->where('amount_minor', '<=', $criteria->priceMax)));
        }
    }

    /**
     * Without the search service: exact words only, over the same public text.
     *
     * @param  Builder<Profile>  $query
     */
    private function plainMatch(Builder $query, string $text): void
    {
        $like = '%'.addcslashes($text, '%_\\').'%';

        $query->where(fn (Builder $q) => $q->where('profiles.display_name', 'ilike', $like)
            ->orWhere('profiles.description', 'ilike', $like)
            ->orWhereHas('cities', fn (Builder $c) => $c->where('cities.name', 'ilike', $like))
            ->orWhereHas('services', fn (Builder $s) => $s->where('services.name', 'ilike', $like)));
    }
}
