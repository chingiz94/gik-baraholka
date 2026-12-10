<?php

namespace App\Actions;

use App\Models\Advert;
use App\Models\ExportLog;
use App\Models\User;
use App\Queries\AdvertDirectory;
use App\Support\LocalTime;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportAdverts
{
    public function __construct(private readonly AdvertDirectory $directory) {}

    public function download(array $filters, User $moderator): StreamedResponse
    {
        $now = now();
        $name = 'export_adverts_'.LocalTime::display($now, 'Y-m-d_H-i').'.csv';

        return response()->streamDownload(function () use ($filters, $moderator, $now) {
            $output = fopen('php://output', 'wb');

            try {
                DB::transaction(function () use ($output, $filters, $moderator, $now) {
                    fwrite($output, "\xEF\xBB\xBF");
                    $this->write($output, [
                        'ID', 'Заголовок', 'Категория', 'Цена', 'Статус', 'Номер телефона автора',
                        'Email автора', 'Текст', 'Дата размещения', 'Коды активных платных услуг',
                    ]);

                    [$column, $direction] = $this->directory->order($filters);
                    // The row number is a single ordered cursor, including ties in the chosen sort column.
                    $positions = $this->directory->matching($filters, $now)->select('adverts.id')
                        ->selectRaw("ROW_NUMBER() OVER (ORDER BY {$column} {$direction}, adverts.id {$direction}) AS export_position");
                    $query = Advert::query()->joinSub($positions, 'positions', 'positions.id', '=', 'adverts.id');
                    $rows = $this->directory->displayColumns($query)->addSelect('positions.export_position')
                        ->with(['services' => fn ($services) => $services->active($now)->orderBy('type')]);

                    $count = 0;
                    $rows->chunkById(1000, function ($chunk) use ($output, &$count) {
                        foreach ($chunk as $advert) {
                            $this->write($output, [
                                $advert->id, $advert->title, $advert->category_name, $advert->price,
                                $advert->status->value, Phone::format($advert->author_phone), $advert->author_email,
                                $advert->body, LocalTime::display($advert->published_at, 'Y-m-d'),
                                $advert->services->map(fn ($service) => $service->type->value)->unique()->implode(' '),
                            ]);
                            $count++;
                        }
                        fflush($output);
                    }, 'positions.export_position', 'export_position');

                    ExportLog::query()->create([
                        'moderator_id' => $moderator->id,
                        'filters' => $filters,
                        'row_count' => $count,
                        'created_at' => $now,
                    ]);
                });
            } finally {
                fclose($output);
            }
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Accel-Buffering' => 'no']);
    }

    private function write($output, array $fields): void
    {
        fputcsv($output, $fields, ';', '"', '', "\r\n");
    }
}
