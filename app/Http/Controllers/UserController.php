<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsersRequest;
use App\Models\User;
use App\Queries\UserDirectory;
use App\Support\StatusCounts;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(UsersRequest $request, UserDirectory $directory): View
    {
        $filters = $request->validated();

        return view('users.index', [
            'filters' => $filters,
            'users' => $directory->matching($filters)->paginate(20)->withQueryString(),
        ]);
    }

    public function show(User $user): View
    {
        return view('users.show', [
            'member' => $user,
            'counts' => StatusCounts::for($user->adverts()),
            'adverts' => $user->adverts()->latest()->orderByDesc('id')->paginate(20),
        ]);
    }
}
