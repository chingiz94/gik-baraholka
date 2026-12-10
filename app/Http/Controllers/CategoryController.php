<?php

namespace App\Http\Controllers;

use App\Actions\ManageCategories;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Queries\CategoryTree;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(CategoryTree $tree): View
    {
        return view('categories.index', ['categories' => $tree->rows()->paginate(20)->withQueryString()]);
    }

    public function create(): View
    {
        return $this->form(new Category);
    }

    public function store(CategoryRequest $request, ManageCategories $manager): RedirectResponse
    {
        $manager->save($request->validated());

        return to_route('categories.index')->with('success', 'Категория добавлена.');
    }

    public function edit(Category $category): View
    {
        return $this->form($category);
    }

    public function update(CategoryRequest $request, Category $category, ManageCategories $manager): RedirectResponse
    {
        $manager->save($request->validated(), $category);

        return to_route('categories.index')->with('success', 'Категория сохранена.');
    }

    public function destroy(Category $category, ManageCategories $manager): RedirectResponse
    {
        $manager->delete($category);

        return to_route('categories.index')->with('success', 'Категория удалена.');
    }

    private function form(Category $category): View
    {
        return view('categories.form', [
            'category' => $category,
            'parents' => Category::query()->whereNull('parent_id')->whereKeyNot($category->id ?? 0)->orderBy('name')->get(),
        ]);
    }
}
