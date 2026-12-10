<?php

namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LoadTestSeeder extends Seeder
{
    public function run(): void
    {
        $authors = User::query()->where('role', Role::User)->pluck('id')->all();
        $categories = Category::query()->whereNotNull('parent_id')->pluck('id')->all();
        if ($authors === [] || $categories === []) {
            throw new RuntimeException('Сначала выполните DatabaseSeeder.');
        }

        $started = now();
        $statuses = AdvertStatus::cases();
        for ($batch = 0; $batch < 100; $batch++) {
            $rows = [];
            for ($offset = 0; $offset < 500; $offset++) {
                $index = $batch * 500 + $offset;
                $status = $statuses[$index % count($statuses)];
                $created = $started->copy()->subMinutes(1 + $index);
                $rows[] = [
                    'user_id' => $authors[$index % count($authors)],
                    'category_id' => $categories[$index % count($categories)],
                    'title' => "Нагрузочный лот {$index}",
                    'body' => 'Тестовое объявление для проверки экспорта и фильтров.',
                    'price' => (50 + $index % 1000).'.00',
                    'views' => $index % 7000,
                    'status' => $status->value,
                    'created_at' => $created,
                    'updated_at' => $created,
                    'published_at' => $status === AdvertStatus::Published ? $created->copy()->addMinute() : null,
                ];
            }
            DB::table('adverts')->insert($rows);
        }
    }
}
