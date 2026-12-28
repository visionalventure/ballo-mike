<?php

namespace App\Domain\Search;

use App\Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Collection;
use Meilisearch\Client;
use Meilisearch\Contracts\DocumentsQuery;
use Throwable;

/**
 * Meilisearch holds a copy of public text only, to match words with typo tolerance. PostgreSQL
 * decides what is visible: every match is checked again before anybody sees it.
 */
class SearchIndex
{
    public const RELATIONS = ['country', 'cities.region', 'services.category'];

    private function client(): Client
    {
        return new Client((string) config('search.host'), config('search.key'),
            new \GuzzleHttp\Client(['connect_timeout' => 1, 'timeout' => 3]));
    }

    private function name(): string
    {
        return (string) config('search.index');
    }

    /**
     * Public text only. Never contacts, ages, owners, verification or moderation data.
     *
     * @return array<string, mixed>
     */
    public static function document(Profile $profile): array
    {
        return [
            'id' => $profile->id,
            'country_id' => $profile->country_id,
            'name' => $profile->display_name,
            'cities' => $profile->cities->pluck('name')->all(),
            'regions' => $profile->cities->map(fn ($city) => $city->region->name)->unique()->values()->all(),
            'country' => $profile->country->name,
            'services' => $profile->services->pluck('name')->all(),
            'categories' => $profile->services->map(fn ($service) => $service->category->name)->unique()->values()->all(),
            'description' => (string) $profile->description,
        ];
    }

    public function configure(): void
    {
        $this->finish($this->client()->createIndex($this->name(), ['primaryKey' => 'id']));
        $this->finish($this->client()->index($this->name())->updateSettings([
            'searchableAttributes' => ['name', 'cities', 'regions', 'country', 'services', 'categories', 'description'],
            'filterableAttributes' => ['country_id'],
            'displayedAttributes' => ['id'],
            'pagination' => ['maxTotalHits' => (int) config('search.max_matches')],
        ]));
    }

    /** @param Collection<int, Profile> $profiles */
    public function put(Collection $profiles): void
    {
        if ($profiles->isNotEmpty()) {
            $this->finish($this->client()->index($this->name())->addDocuments($profiles->map(self::document(...))->values()->all(), 'id'));
        }
    }

    /** @param list<string> $ids */
    public function remove(array $ids): void
    {
        if ($ids !== []) {
            $this->finish($this->client()->index($this->name())->deleteDocuments($ids));
        }
    }

    public function drop(): void
    {
        $this->finish($this->client()->deleteIndex($this->name()));
    }

    /** @return list<string> */
    public function ids(): array
    {
        $ids = [];
        $query = (new DocumentsQuery)->setFields(['id'])->setLimit(1000);

        do {
            $page = $this->client()->index($this->name())->getDocuments($query->setOffset(count($ids)))->getResults();
            $ids = [...$ids, ...array_column($page, 'id')];
        } while (count($page) === 1000);

        return $ids;
    }

    /**
     * @return list<string>|null matching ids, best first; null when the search service is unavailable
     */
    public function match(string $text, ?string $countryId = null): ?array
    {
        if (! config('search.enabled')) {
            return null;
        }

        try {
            $hits = $this->client()->index($this->name())->search($text, array_filter([
                'limit' => (int) config('search.max_matches'),
                'filter' => $countryId ? 'country_id = "'.$countryId.'"' : null,
                'attributesToRetrieve' => ['id'],
                'matchingStrategy' => 'all',
            ]))->getHits();
        } catch (Throwable $e) {
            report($e); // the query itself is never logged

            return null;
        }

        return array_column($hits, 'id');
    }

    /** @param array<string, mixed> $task */
    private function finish(array $task): void
    {
        if (config('search.wait')) {
            $this->client()->waitForTask($task['taskUid'], 10000);
        }
    }
}
