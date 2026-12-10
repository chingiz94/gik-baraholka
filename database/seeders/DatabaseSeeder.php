<?php

namespace Database\Seeders;

use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Models\Advert;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public const CSV_BODY = "Состояние: \"как новый\";\nкомплект полный, коробка есть";

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedDemo();
        });
    }

    private function seedDemo(): void
    {
        $now = now();
        $moderator = User::factory()->moderator()->create([
            'name' => 'Данияр Садыков', 'email' => 'moderator@geek.test', 'phone' => '77000000001',
        ]);
        $author = User::factory()->create([
            'name' => 'Алия Касымова', 'email' => 'user@geek.test', 'phone' => '77000000002',
        ]);
        $otherModerator = User::factory()->moderator()->create([
            'name' => 'Мадина Ахметова', 'email' => 'moderator2@geek.test', 'phone' => '77000000003',
        ]);
        User::factory()->create([
            'name' => 'Артур Волков', 'email' => 'artur@geek.test', 'phone' => '77000000004',
        ]);
        User::factory()->create([
            'id' => 5, 'name' => 'Тимур Ким', 'email' => 'user5@geek.test', 'phone' => '77000000005',
        ]);
        $authors = User::factory()->count(97)->create()->pluck('id')->prepend($author->id)->all();

        $catalog = [
            'LEGO' => [
                'Technic' => ['Гоночный болид Technic', 'Внедорожник с подвеской', 'Раллийная машина из конструктора'],
                'City' => ['Городской поезд', 'Пожарная станция', 'Космический ровёр'],
                'Аксессуары' => ['Прозрачные витрины', 'Подставка для минифигурок', 'Комплект колёс и шин'],
                'Минифигурки' => ['Астронавт с аксессуарами', 'Серия фигурок в коробке', 'Городские минифигурки'],
            ],
            'Настольные игры' => [
                'Стратегии' => ['Каркассон с дополнением', 'Остров духов', 'Эверделл в русском издании'],
                'Для компании' => ['Кодовые имена', 'Имаджинариум', 'Крокодил для компании'],
                'Аксессуары' => ['Органайзер для карт', 'Набор кубиков D20', 'Игровой коврик'],
                'Карточные игры' => ['Колода для покера', 'Набор карт с протекторами', 'Карточная игра для двоих'],
            ],
            'Книги и комиксы' => [
                'Фантастика' => ['Дюна в твёрдом переплёте', 'Сборник рассказов Брэдбери', 'Пикник на обочине'],
                'Комиксы' => ['Альбом графических новелл', 'Коллекция комиксов Marvel', 'Графический роман'],
                'Манга' => ['Первые тома манги', 'Манга в коллекционном издании', 'Манга на японском'],
            ],
            'Коллекции' => [
                'Фигурки' => ['Фигурка космонавта', 'Робот в оригинальной коробке', 'Виниловая фигурка'],
                'Модели' => ['Модель раллийного автомобиля', 'Сборная модель самолёта', 'Модель паровоза'],
                'Сувениры' => ['Набор значков', 'Открытки с фестиваля', 'Магнит с выставки'],
            ],
            'Отдам даром' => [
                'Обмен и подарки' => ['Подарю набор деталей', 'Отдам коробку с карточками', 'Подарю закладки'],
                'Книги за самовывоз' => ['Книги для начинающих', 'Детские энциклопедии', 'Сборник фантастики'],
            ],
        ];
        $entries = [];
        $ids = [];
        foreach ($catalog as $rootName => $children) {
            $root = Category::create(['name' => $rootName, 'slug' => $rootName === 'Отдам даром' ? 'free' : Str::slug($rootName, '-', 'ru')]);
            foreach ($children as $name => $titles) {
                $category = Category::create([
                    'parent_id' => $root->id, 'name' => $name, 'slug' => $root->slug.'-'.Str::slug($name, '-', 'ru'),
                ]);
                $ids[$rootName][$name] = $category->id;
                $entries[] = ['id' => $category->id, 'titles' => $titles, 'free' => $root->slug === 'free'];
            }
        }
        Category::create(['name' => 'Пустая категория', 'slug' => 'empty']);
        $declinedOnly = Category::create(['name' => 'Только отклонённые', 'slug' => 'declined-only']);

        $lego = $ids['LEGO']['Technic'];
        $example = Advert::factory()->published()->create([
            'user_id' => $author->id, 'category_id' => $lego, 'title' => 'Скидка 100% на набор_LEGO',
            'views' => 3500, 'price' => '32000.00', 'body' => self::CSV_BODY,
            'created_at' => $now->copy()->subDays(3), 'published_at' => $now->copy()->subDays(2),
        ]);
        $example->photos()->createMany([
            ['path' => 'images/rally-front.webp', 'sort_order' => 10],
            ['path' => 'images/rally-rear.webp', 'sort_order' => 20],
        ]);
        $example->statusHistory()->create([
            'moderator_id' => $moderator->id, 'from_status' => AdvertStatus::Moderation,
            'to_status' => AdvertStatus::Published, 'created_at' => $example->published_at,
        ]);

        $this->service($example, ServiceType::Top, -4, -3, $moderator->id);
        $this->service($example, ServiceType::Urgent, -3, 4, $moderator->id, $otherModerator->id);
        $this->service($example, ServiceType::Badge, -1, 13, $moderator->id);
        $this->service($example, ServiceType::Badge, 13, 27, $moderator->id);

        foreach (['Неполное объявление', 'Повторное объявление'] as $title) {
            $item = Advert::factory()->create([
                'user_id' => $author->id, 'category_id' => $declinedOnly->id, 'title' => $title,
                'status' => AdvertStatus::Declined, 'created_at' => $now->copy()->subDays(3),
            ]);
            $item->statusHistory()->create([
                'moderator_id' => $otherModerator->id, 'from_status' => AdvertStatus::Moderation,
                'to_status' => AdvertStatus::Declined, 'reason' => 'Недостаточно сведений о предмете.',
                'created_at' => $now->copy()->subDays(2),
            ]);
        }

        Advert::factory()->create([
            'user_id' => 5, 'category_id' => $lego, 'title' => 'Technic: объявление с нулевой ценой',
            'price' => '0.00', 'created_at' => $now->copy()->subMinutes(4),
        ]);
        Advert::factory()->create([
            'user_id' => 5, 'category_id' => $ids['Отдам даром']['Обмен и подарки'],
            'title' => 'Отдам набор деталей бесплатно', 'price' => '0.00', 'created_at' => $now->copy()->subMinutes(3),
        ]);

        $rows = [];
        $photos = [];
        $history = [];
        $firstId = (int) Advert::query()->max('id') + 1;
        $bodies = [
            'Полный комплект, аккуратное хранение. Возможен самовывоз.',
            'Все детали на месте, коробка слегка потёрта. Отправлю по Казахстану.',
            'Один владелец. Есть инструкция и упаковка. Могу показать при встрече.',
            'Хорошее состояние, вынут из коробки для осмотра.',
        ];
        for ($index = 0; $index < 1000; $index++) {
            $entry = $entries[$index % count($entries)];
            $status = AdvertStatus::cases()[$index % 3];
            $created = $now->copy()->subHours(random_int(4, 24 * 90));
            $processed = $created->copy()->addHours(2);
            $id = $firstId + $index;
            $title = $entry['titles'][intdiv($index, count($entries)) % count($entry['titles'])];

            $rows[] = [
                'id' => $id, 'category_id' => $entry['id'], 'user_id' => $authors[array_rand($authors)],
                'title' => $title, 'body' => $bodies[$index % count($bodies)],
                'price' => $entry['free'] ? '0.00' : (random_int(12, 500) * 100).'.00',
                'views' => random_int(0, 6000), 'status' => $status->value,
                'created_at' => $created, 'updated_at' => $status === AdvertStatus::Moderation ? $created : $processed,
                'published_at' => $status === AdvertStatus::Published ? $processed : null,
            ];
            if ($title === 'Раллийная машина из конструктора') {
                $photos[] = ['advert_id' => $id, 'path' => 'images/rally-front.webp', 'sort_order' => 10];
            }
            if ($status !== AdvertStatus::Moderation) {
                $history[] = [
                    'advert_id' => $id, 'moderator_id' => $index % 2 ? $moderator->id : $otherModerator->id,
                    'from_status' => AdvertStatus::Moderation->value, 'to_status' => $status->value,
                    'reason' => $status === AdvertStatus::Declined ? 'Требуется уточнить описание товара.' : null,
                    'created_at' => $processed,
                ];
            }
        }
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('adverts')->insert($chunk);
        }
        foreach (array_chunk($history, 250) as $chunk) {
            DB::table('advert_status_history')->insert($chunk);
        }
        DB::table('advert_photos')->insert($photos);

        $recent = Advert::query()->where('status', AdvertStatus::Published)->whereKeyNot($example->id)
            ->latest('published_at')->limit(18)->get();
        foreach ($recent as $index => $advert) {
            $type = ServiceType::cases()[$index % count(ServiceType::cases())];
            $this->service($advert, $type, 0, $type->tariff()['days'], $otherModerator->id);
        }
    }

    private function service(Advert $advert, ServiceType $type, int $start, int $end, int $moderator, ?int $disabledBy = null): void
    {
        $today = now()->startOfDay();
        $advert->services()->create([
            'type' => $type, 'starts_at' => $today->copy()->addDays($start), 'ends_at' => $today->copy()->addDays($end),
            'price' => $type->tariff()['price'], 'activated_by' => $moderator,
            'created_at' => $today->copy()->addDays(min($start, 0)),
            'disabled_at' => $disabledBy === null ? null : $today->copy()->subDay(),
            'disabled_by' => $disabledBy,
        ]);
    }
}
