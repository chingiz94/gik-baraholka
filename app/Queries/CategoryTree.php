<?php

namespace App\Queries;

use App\Enums\AdvertStatus;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CategoryTree
{
    public function rows(): Builder
    {
        $counts = DB::table('adverts')
            ->selectRaw('category_id, COUNT(*) AS total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS published', [AdvertStatus::Published->value])
            ->groupBy('category_id');
        $rollups = DB::table('categories AS child')
            ->joinSub(clone $counts, 'child_counts', 'child_counts.category_id', '=', 'child.id')
            ->whereNotNull('child.parent_id')
            ->selectRaw('child.parent_id, SUM(child_counts.total) AS total, SUM(child_counts.published) AS published')
            ->groupBy('child.parent_id');

        return $this->tree()
            ->leftJoinSub($counts, 'direct_counts', 'direct_counts.category_id', '=', 'categories.id')
            ->leftJoinSub($rollups, 'rollups', 'rollups.parent_id', '=', 'categories.id')
            ->selectRaw('COALESCE(direct_counts.total, 0) + COALESCE(rollups.total, 0) AS advert_count')
            ->selectRaw('COALESCE(direct_counts.published, 0) + COALESCE(rollups.published, 0) AS published_count');
    }

    public function options(): Collection
    {
        return $this->tree()->get();
    }

    private function tree(): Builder
    {
        return Category::query()->leftJoin('categories AS parents', 'parents.id', '=', 'categories.parent_id')
            ->select('categories.*', 'parents.name AS parent_name')
            ->orderByRaw('COALESCE(categories.parent_id, categories.id)')
            ->orderByRaw('CASE WHEN categories.parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('categories.name')
            ->orderBy('categories.id');
    }
}
