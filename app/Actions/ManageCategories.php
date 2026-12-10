<?php

namespace App\Actions;

use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ManageCategories
{
    public function save(array $data, ?Category $category = null): Category
    {
        try {
            return DB::transaction(function () use ($data, $category) {
                // Serialize changes to the tree and the allocation of slugs.
                $tree = Category::query()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $id = $category?->id;
                $parent = $data['parent_id'] ?? null;
                $current = $id === null ? new Category : ($tree->get($id) ?? Category::findOrFail($id));

                if ($parent !== null && ((int) $parent === $id || $tree->get($parent)?->parent_id !== null || ! $tree->has($parent))) {
                    throw ValidationException::withMessages(['parent_id' => 'Выберите существующую корневую категорию.']);
                }
                if ($parent !== null && $id !== null && $tree->contains('parent_id', $id)) {
                    throw ValidationException::withMessages(['parent_id' => 'Нельзя перенести категорию, пока у неё есть подкатегории.']);
                }

                $duplicate = Category::query()->where('parent_id', $parent)->where('name', $data['name'])
                    ->when($id !== null, fn ($query) => $query->whereKeyNot($id))->exists();
                if ($duplicate) {
                    $this->duplicateName();
                }

                if (! $current->exists) {
                    $base = substr(Str::slug($data['name'], '-', 'ru') ?: 'category', 0, 145);
                    $taken = $tree->pluck('slug')->flip();
                    $slug = $base;
                    for ($suffix = 2; $taken->has($slug); $suffix++) {
                        $slug = $base.'-'.$suffix;
                    }
                    $current->slug = $slug;
                }

                $current->fill(['name' => $data['name'], 'parent_id' => $parent])->save();

                return $current;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->duplicateName();
        }
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $locked = Category::query()->lockForUpdate()->findOrFail($category->id);
            $children = $locked->children()->count();
            $adverts = $locked->adverts()->count();

            if ($children || $adverts) {
                $reasons = array_filter([
                    $children ? "подкатегорий — {$children}" : null,
                    $adverts ? "привязанных объявлений — {$adverts}" : null,
                ]);

                throw ValidationException::withMessages(['category' => 'Нельзя удалить: '.implode(', ', $reasons).'.']);
            }

            $locked->delete();
        }, 3);
    }

    private function duplicateName(): never
    {
        throw ValidationException::withMessages(['name' => 'У этого родителя уже есть категория с таким названием.']);
    }
}
