<?php

namespace App\Http\Controllers;

use App\Actions\ExportAdverts;
use App\Http\Requests\AdvertFiltersRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __invoke(AdvertFiltersRequest $request, ExportAdverts $export): StreamedResponse
    {
        return $export->download($request->validated(), $request->user());
    }
}
