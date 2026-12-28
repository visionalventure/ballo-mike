<?php

namespace App\Http\Controllers\Public;

use App\Domain\Agencies\Models\Agency;
use App\Domain\Content\Models\SitePage;
use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Profiles\Models\Profile;
use App\Domain\Services\Models\ServiceCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DirectoryController
{
    private const CARD = ['cities', 'country', 'agency', 'photos'];

    public function home(): View
    {
        return view('public.home', [
            'countries' => Country::query()->available()->with(['cities' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'recent' => Profile::query()->visibleToPublic()->with(self::CARD)->latest('published_at')->limit(8)->get(),
        ]);
    }

    public function browse(Request $request, ?string $iso = null, ?string $citySlug = null): View
    {
        $country = $city = null;
        $iso ??= $request->string('country')->toString() ?: null;

        if ($iso !== null) {
            $country = Country::query()->available()->where('iso_code', strtoupper($iso))->firstOrFail();
        }

        $citySlug ??= $request->string('city')->toString() ?: null;

        if ($country && $citySlug !== null) {
            $city = City::where('country_id', $country->id)->where('slug', $citySlug)->firstOrFail();
        }

        $category = $country ? $request->string('category')->toString() ?: null : null;
        $type = in_array($request->query('type'), ['individual', 'agency'], true) ? $request->query('type') : null;

        $listings = Profile::query()->visibleToPublic()->with(self::CARD)
            ->when($country, fn (Builder $q) => $q->where('profiles.country_id', $country->id))
            ->when($city, fn (Builder $q) => $q->whereHas('cities', fn (Builder $c) => $c->where('cities.id', $city->id)))
            ->when($category, fn (Builder $q) => $q->whereHas('services', fn (Builder $s) => $s->where('enabled', true)
                ->whereHas('category', fn (Builder $c) => $c->where('slug', $category)->where('enabled', true))))
            ->when($type === 'individual', fn (Builder $q) => $q->whereNull('agency_id'))
            ->when($type === 'agency', fn (Builder $q) => $q->whereNotNull('agency_id'))
            ->latest('published_at')->latest('id')
            ->paginate(24)->withQueryString();

        return view('public.browse', [
            'listings' => $listings, 'country' => $country, 'city' => $city, 'category' => $category, 'type' => $type,
            'countries' => Country::query()->available()->orderBy('name')->get(),
            'cities' => $country ? City::where('country_id', $country->id)->orderBy('name')->get() : collect(),
            'categories' => $country ? ServiceCategory::where('country_id', $country->id)->where('enabled', true)->orderBy('name')->get() : collect(),
        ]);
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
