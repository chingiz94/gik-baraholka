<?php

namespace App\Support;

use App\Enums\AdvertStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

final class StatusCounts
{
    public static function for(Builder|Relation $adverts): array
    {
        $totals = $adverts->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return collect(AdvertStatus::cases())->mapWithKeys(fn (AdvertStatus $status) => [
            $status->value => (int) ($totals[$status->value] ?? 0),
        ])->all();
    }
}
