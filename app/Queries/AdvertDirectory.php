<?php

namespace App\Queries;

use App\Models\Advert;
use App\Models\Category;
use App\Support\LocalTime;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

final class AdvertDirectory
{
    public function matching(array $filters, DateTimeInterface $now): Builder
    {
        $adverts = Advert::query();
        $adverts->when($filters['status'] ?? null, fn (Builder $query, array $statuses) => $query->whereIn('adverts.status', $statuses));
        $adverts->when($filters['category'] ?? null, function (Builder $query, int $id) {
            $categories = Category::query()->select('id')->whereKey($id)->orWhere('parent_id', $id);
            $query->whereIn('adverts.category_id', $categories);
        });

        foreach (['price_from' => '>=', 'price_to' => '<='] as $key => $operator) {
            if (isset($filters[$key])) {
                $adverts->where('adverts.price', $operator, $filters[$key]);
            }
        }
        if (isset($filters['date_from'])) {
            $adverts->where('adverts.created_at', '>=', LocalTime::dayStart($filters['date_from']));
        }
        if (isset($filters['date_to'])) {
            $adverts->where('adverts.created_at', '<', LocalTime::dayStart($filters['date_to'])
                ->setTimezone(config('adverts.timezone'))->addDay()->utc());
        }
        if ($filters['active'] ?? false) {
            $adverts->whereHas('services', fn (Builder $services) => $services->active($now));
        }

        $terms = preg_split('/\s+/u', $filters['q'] ?? '', -1, PREG_SPLIT_NO_EMPTY);
        foreach ($terms as $word) {
            $pattern = '%'.strtr(mb_strtolower($word), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $adverts->where(function (Builder $query) use ($pattern) {
                $query->whereRaw("LOWER(adverts.title) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(adverts.body) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('author', fn (Builder $author) => $author->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('category', function (Builder $category) use ($pattern) {
                        $category->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereHas('parent', fn (Builder $parent) => $parent->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
                    });
            });
        }

        return $adverts;
    }

    /** @return array{string, string} */
    public function order(array $filters): array
    {
        return match ($filters['sort'] ?? 'created_desc') {
            'created_asc' => ['adverts.created_at', 'asc'],
            'price_desc' => ['adverts.price', 'desc'],
            'price_asc' => ['adverts.price', 'asc'],
            'views_desc' => ['adverts.views', 'desc'],
            'views_asc' => ['adverts.views', 'asc'],
            default => ['adverts.created_at', 'desc'],
        };
    }

    public function displayColumns(Builder $query): Builder
    {
        return $query->join('categories AS category', 'category.id', '=', 'adverts.category_id')
            ->leftJoin('categories AS parent', 'parent.id', '=', 'category.parent_id')
            ->join('users AS author', 'author.id', '=', 'adverts.user_id')
            ->select('adverts.*', 'author.name AS author_name', 'author.phone AS author_phone', 'author.email AS author_email')
            ->selectRaw("CONCAT_WS(' / ', parent.name, category.name) AS category_name");
    }
}
