<?php

namespace Tests\Feature;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_uses_all_filtered_pages_same_sort_and_variant_escaping(): void
    {
        $this->travelTo(Carbon::parse('2026-09-12 20:00:00', 'UTC'));
        $moderator = User::factory()->moderator()->create();
        $author = User::factory()->create(['phone' => '77000000002', 'email' => 'user@geek.test']);
        $root = Category::factory()->create(['name' => 'LEGO']);
        $child = Category::factory()->create(['name' => 'Technic', 'parent_id' => $root->id]);
        $common = ['category_id' => $child->id, 'user_id' => $author->id, 'title' => 'Набор LEGO', 'price' => '300.00'];
        $group = Advert::factory()->count(21)->published()->create($common);
        $wanted = Advert::factory()->published()->create(array_replace($common, [
            'title' => 'Набор; LEGO', 'body' => DatabaseSeeder::CSV_BODY, 'price' => '500.00',
            'published_at' => now()->subHour(),
        ]));
        $wanted->services()->create([
            'type' => ServiceType::Top, 'starts_at' => now(), 'ends_at' => now()->addDay(),
            'price' => '300.00', 'activated_by' => $moderator->id,
        ]);
        $wanted->services()->create([
            'type' => ServiceType::Badge, 'starts_at' => now()->subDays(14), 'ends_at' => now(),
            'price' => '1500.00', 'activated_by' => $moderator->id,
        ]);
        Advert::factory()->create(array_replace($common, ['price' => '900.00']));
        Advert::factory()->published()->create(['user_id' => $author->id, 'price' => '600.00']);

        $filters = [
            'status' => [AdvertStatus::Published->value], 'category' => $root->id, 'q' => 'набор', 'sort' => 'price_desc',
        ];
        $response = $this->actingAs($moderator)->get(route('adverts.export', $filters + ['page' => 2]));
        $response->assertOk()->assertDownload('export_adverts_2026-09-13_01-00.csv');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, substr($csv, 3));
        rewind($stream);
        $header = fgetcsv($stream, 0, ';', '"', '');
        $this->assertCount(10, $header);
        $this->assertSame([
            (string) $wanted->id, 'Набор; LEGO', 'LEGO / Technic', '500.00', 'published',
            '+7 (700) 000-00-02', 'user@geek.test', DatabaseSeeder::CSV_BODY, '2026-09-13', 'top',
        ], fgetcsv($stream, 0, ';', '"', ''));
        $ids = [];
        while (($row = fgetcsv($stream, 0, ';', '"', '')) !== false) {
            $ids[] = (int) $row[0];
        }
        fclose($stream);
        $this->assertSame($group->pluck('id')->reverse()->values()->all(), $ids);

        $log = ExportLog::query()->sole();
        $this->assertSame(22, $log->row_count);
        $this->assertEquals($filters, array_intersect_key($log->filters, $filters));
        $this->assertSame($moderator->id, $log->moderator_id);
    }
}
