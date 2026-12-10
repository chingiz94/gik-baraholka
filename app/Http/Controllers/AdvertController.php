<?php

namespace App\Http\Controllers;

use App\Actions\ChangeAdvertStatus;
use App\Actions\ManageAdvertServices;
use App\Enums\AdvertStatus;
use App\Enums\ServiceType;
use App\Http\Requests\AdvertFiltersRequest;
use App\Http\Requests\ChangeStatusRequest;
use App\Http\Requests\EnableServiceRequest;
use App\Models\Advert;
use App\Models\AdvertService;
use App\Queries\AdvertDirectory;
use App\Queries\CategoryTree;
use App\Support\StatusCounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvertController extends Controller
{
    public function index(AdvertFiltersRequest $request, AdvertDirectory $directory, CategoryTree $categories): View
    {
        $filters = $request->validated();
        $now = now();
        [$column, $direction] = $directory->order($filters);
        $query = $directory->displayColumns($directory->matching($filters, $now));

        return view('adverts.index', [
            'filters' => $filters,
            'categories' => $categories->options(),
            'adverts' => $query->with(['firstPhoto', 'services' => fn ($q) => $q->active($now)])
                ->orderBy($column, $direction)->orderBy('adverts.id', $direction)
                ->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Advert $advert): View
    {
        $advert->load(['category.parent', 'author']);

        return view('adverts.show', [
            'advert' => $advert,
            'counts' => StatusCounts::for($advert->author->adverts()),
            'photos' => $advert->photos()->paginate(20, ['*'], 'photos')->withQueryString(),
            'history' => $advert->statusHistory()->with('moderator')->latest()->orderByDesc('id')
                ->paginate(20, ['*'], 'history')->withQueryString(),
            'services' => $advert->services()->with(['activator', 'disabler'])->latest()->orderByDesc('id')
                ->paginate(20, ['*'], 'services')->withQueryString(),
            'now' => now(),
        ]);
    }

    public function status(ChangeStatusRequest $request, Advert $advert, ChangeAdvertStatus $action): RedirectResponse
    {
        $action->execute($advert, $request->enum('expected_status', AdvertStatus::class),
            $request->enum('status', AdvertStatus::class), $request->validated('reason'), $request->user());

        return to_route('adverts.show', $advert)->with('success', 'Статус объявления обновлён.');
    }

    public function enable(EnableServiceRequest $request, Advert $advert, ManageAdvertServices $action): RedirectResponse
    {
        $action->enable($advert, $request->enum('type', ServiceType::class), $request->user());

        return to_route('adverts.show', $advert)->with('success', 'Услуга добавлена.');
    }

    public function disable(Request $request, Advert $advert, AdvertService $service, ManageAdvertServices $action): RedirectResponse
    {
        $action->disable($advert, $service, $request->user());

        return to_route('adverts.show', $advert)->with('success', 'Услуга отключена.');
    }
}
