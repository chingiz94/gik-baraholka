<?php

namespace App\Queries;

use App\Enums\AdvertStatus;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;

final class UserDirectory
{
    public function matching(array $filters): Builder
    {
        $query = User::query()->withCount([
            'adverts AS published_count' => fn ($adverts) => $adverts->where('status', AdvertStatus::Published),
        ]);
        $term = $filters['q'] ?? '';

        if ($term !== '') {
            $phone = Phone::normalize($term);
            $query->where(function (Builder $match) use ($term, $phone) {
                $match->where('email', mb_strtolower($term));
                $id = ltrim($term, '0');

                if (ctype_digit($term) && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                    $match->orWhere('id', (int) $id);
                }
                if ($phone !== null) {
                    $match->orWhere('phone', $phone);
                }
            });
        }

        return match ($filters['sort'] ?? 'recent') {
            'published_desc' => $query->orderByDesc('published_count')->orderByDesc('id'),
            'published_asc' => $query->orderBy('published_count')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }
}
