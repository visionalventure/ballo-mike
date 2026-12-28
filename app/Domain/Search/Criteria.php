<?php

namespace App\Domain\Search;

use App\Domain\Locations\Models\City;
use App\Domain\Locations\Models\Country;
use App\Domain\Locations\Models\Region;
use App\Domain\Profiles\Money;

/** What a visitor asked for. Everything below the country only means something inside one. */
final class Criteria
{
    public const SORTS = ['newest', 'price_low', 'price_high'];

    public const SINCE = [7, 30];

    public ?Country $country = null;

    public ?Region $region = null;

    public ?City $city = null;

    public string $text = '';

    public ?string $category = null;

    public ?string $gender = null;

    public ?string $type = null;

    public ?int $since = null;

    public bool $online = false;

    public ?int $priceMin = null;

    public ?int $priceMax = null;

    public string $sort = 'newest';

    /**
     * Unknown values are ignored; a closed or unknown country or city is a 404.
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function from(array $input): self
    {
        $text = fn (string $key) => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $new = new self;
        $new->text = mb_substr($text('q'), 0, 100);
        $new->type = in_array($text('type'), ['individual', 'agency'], true) ? $text('type') : null;
        $new->since = in_array((int) $text('since'), self::SINCE, true) ? (int) $text('since') : null;

        $new->online = $text('online') === '1';

        if ($text('country') === '') {
            return $new;
        }

        $country = Country::query()->available()->where('iso_code', strtoupper($text('country')))->firstOrFail();
        $new->country = $country;

        if ($text('region') !== '') {
            $new->region = Region::where('country_id', $country->id)->where('slug', $text('region'))->firstOrFail();
        }

        if ($text('city') !== '') {
            $new->city = City::where('country_id', $country->id)->where('slug', $text('city'))->firstOrFail();
        }

        $new->category = $text('category') ?: null;
        $new->gender = $text('gender') ?: null;
        $new->priceMin = Money::toMinor($text('price_min'), $country->currency_code);
        $new->priceMax = Money::toMinor($text('price_max'), $country->currency_code);
        $new->sort = in_array($text('sort'), self::SORTS, true) ? $text('sort') : 'newest';

        return $new;
    }

    /** @return array<string, string> the same request as query-string values */
    public function toArray(): array
    {
        $currency = $this->country?->currency_code;

        return array_filter([
            'q' => $this->text,
            'country' => $this->country?->iso_code,
            'region' => $this->region?->slug,
            'city' => $this->city?->slug,
            'category' => $this->category,
            'gender' => $this->gender,
            'type' => $this->type,
            'since' => (string) $this->since,
            'online' => $this->online ? '1' : null,
            'price_min' => $this->priceMin ? str_replace(',', '', Money::toDecimal($this->priceMin, (string) $currency)) : null,
            'price_max' => $this->priceMax ? str_replace(',', '', Money::toDecimal($this->priceMax, (string) $currency)) : null,
            'sort' => $this->sort === 'newest' ? null : $this->sort,
        ], fn (?string $value) => $value !== null && $value !== '');
    }
}
