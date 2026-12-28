<?php

namespace App\Http\Controllers\Public;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Content\Models\SitePage;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Locations\Models\Region;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Search\Criteria;
use App\Domain\Search\ListingSearch;
use App\Domain\Services\Models\ServiceCategory;
use App\Domain\Tiers\Models\ListingTier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DirectoryController
{
    public const CARD = ['cities', 'country', 'agency', 'photos', 'owner', 'contacts', 'currentTier.tier'];

    public function home(): View
    {
        $countries = Country::query()->available()->orderBy('name')->get();
        // Listings, places and filters all belong to one country, so the front page shows one.
        $country = $countries->first();
        $listings = $country ? Profile::query()->visibleToPublic()->where('profiles.country_id', $country->id) : null;

        return view('public.home', [
            'countries' => $countries, 'country' => $country,
            'regions' => $this->places($country),
            'genders' => $country ? $country->genders()->where('enabled', true)->get() : collect(),
            'total' => $listings ? (clone $listings)->count() : 0,
            // In a random order, so that nobody is always first.
            'online' => $listings ? (clone $listings)->online()->with(['photos', 'owner'])->inRandomOrder()->limit(14)->get() : collect(),
            'featured' => $country ? $this->featured($country) : [],
            'recent' => $listings ? $listings->with(self::CARD)->latest('published_at')->limit(12)->get() : collect(),
        ]);
    }

    /** @return array<string, Collection<int, Profile>> tier name => its listings, highest tier first */
    private function featured(Country $country): array
    {
        $sections = [];

        foreach (ListingTier::where('country_id', $country->id)->where('enabled', true)->orderByDesc('rank')->orderBy('name')->get() as $tier) {
            $query = Profile::query()->visibleToPublic()->with(self::CARD)
                ->whereHas('currentTier', fn (Builder $a) => $a->where('tier_id', $tier->id));
            ListingSearch::featuredFirst($query);
            $listings = $query->limit(12)->get();

            if ($listings->isNotEmpty()) {
                $sections[$tier->name] = $listings;
            }
        }

        return $sections;
    }

    /** @return Collection<int, Region> */
    private function places(?Country $country): Collection
    {
        return $country
            ? Region::where('country_id', $country->id)->with(['cities' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get()
            : new Collection;
    }

    public function browse(Request $request, ListingSearch $search, ?string $iso = null, ?string $citySlug = null): View
    {
        $criteria = Criteria::from(array_merge($request->query(), array_filter(['country' => $iso, 'city' => $citySlug])));
        $country = $criteria->country;
        $listings = $search->query($criteria)->with(self::CARD)->paginate(24)->withQueryString();

        return view('public.browse', [
            'listings' => $listings, 'criteria' => $criteria, 'degraded' => $search->degraded,
            'countries' => Country::query()->available()->orderBy('name')->get(),
            'regions' => $country ? Region::where('country_id', $country->id)->orderBy('name')->get() : collect(),
            'cities' => $country ? City::where('country_id', $country->id)->orderBy('name')->get() : collect(),
            'categories' => $country ? ServiceCategory::where('country_id', $country->id)->where('enabled', true)->orderBy('name')->get() : collect(),
            'genders' => $country ? $country->genders()->where('enabled', true)->get() : collect(),
            'places' => $this->places($country),
        ]);
    }

    /** Names of places and listings for the search box, from what the visitor could see anyway. */
    public function suggest(Request $request, ListingSearch $search): JsonResponse
    {
        $criteria = Criteria::from($request->only(['q', 'country']));

        if (mb_strlen($criteria->text) < 2) {
            return response()->json([]);
        }

        $like = addcslashes($criteria->text, '%_\\').'%';
        $cities = City::query()->where('name', 'ilike', $like)
            ->whereHas('country', fn (Builder $c) => $c->available()->when($criteria->country, fn (Builder $q) => $q->whereKey($criteria->country?->id)))
            ->orderBy('name')->limit(4)->pluck('name');
        $names = $search->query($criteria)->limit(6)->pluck('display_name');

        return response()->json($cities->merge($names)->unique()->values());
    }

    public function listing(string $slug): View
    {
        return view('public.listing', ['profile' => $this->visibleListing($slug), 'preview' => false, 'revealed' => null]);
    }

    /** Contact details are sent only on an explicit, rate-limited request, so they are not in crawled pages. */
    public function reveal(string $slug): Response
    {
        $profile = $this->visibleListing($slug);

        return response()
            ->view('public.listing', ['profile' => $profile, 'preview' => false, 'revealed' => $profile->contacts->where('is_public', true)])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex');
    }

    public function agency(string $slug): View
    {
        $agency = Agency::query()->visibleToPublic()->with('country')->where('slug', $slug)->firstOrFail();

        return view('public.agency', [
            'agency' => $agency,
            'listings' => Profile::query()->visibleToPublic()->with(self::CARD)->where('agency_id', $agency->id)->latest('published_at')->paginate(24),
        ]);
    }

    public function page(string $slug): View
    {
        return view('public.page', ['page' => SitePage::where('slug', $slug)->where('published', true)->firstOrFail()]);
    }

    public function sitemap(): Response
    {
        $urls = collect([route('home'), route('browse'), route('about'), route('safety'), route('faq')])
            ->merge(Country::query()->available()->get()->map(fn (Country $c) => route('browse.country', strtolower($c->iso_code))))
            ->merge(City::with('country')->whereHas('country', fn (Builder $c) => $c->available())->get()
                ->map(fn (City $city) => route('browse.city', [strtolower($city->country->iso_code), $city->slug])))
            ->merge(Profile::query()->visibleToPublic()->pluck('slug')->map(fn (string $slug) => route('listing', $slug)))
            ->merge(Agency::query()->visibleToPublic()->pluck('slug')->map(fn (string $slug) => route('agency', $slug)));

        return response()->view('public.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /account\nDisallow: /admin\nDisallow: /listings/*/contact\n\nSitemap: ".route('sitemap')."\n";

        return response($body)->header('Content-Type', 'text/plain');
    }

    private function visibleListing(string $slug): Profile
    {
        return Profile::query()->visibleToPublic()->where('slug', $slug)
            ->with(['country.rule', 'cities', 'services', 'rates', 'contacts', 'agency', 'gender', 'owner', 'photos'])->firstOrFail();
    }
}
