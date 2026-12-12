<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;

/**
 * CategoryController - Refactored to use EntityController Hooks
 */
class CategoryController extends EntityController
{
    // Configuration
    protected function getModelClass(): string
    {
        return Category::class;
    }

    protected function getViewPath(): string
    {
        return 'Categories';
    }

    protected function getRouteName(): string
    {
        return 'categories';
    }

    protected function getStoreRequestClass(): ?string
    {
        return StoreCategoryRequest::class;
    }

    protected function getUpdateRequestClass(): ?string
    {
        return UpdateCategoryRequest::class;
    }

    // Customization
    protected function getRelations(): array
    {
        return ['parent', 'books', 'videos', 'audio', 'manuscripts'];
    }

    protected function getWithCount(): array
    {
        return ['books', 'videos', 'audio', 'manuscripts'];
    }

    protected function getSearchFields(): array
    {
        return ['name', 'description'];
    }

    protected function getPerPage(): int
    {
        return 20;
    }

    protected function getCreateSuccessMessage(): string
    {
        return 'تم إنشاء التصنيف بنجاح';
    }

    protected function getUpdateSuccessMessage(): string
    {
        return 'تم تحديث التصنيف بنجاح';
    }

    protected function getDeleteSuccessMessage(): string
    {
        return 'تم حذف التصنيف بنجاح';
    }

    protected function getFormData(): array
    {
        $category = request()->route('category');
        $id = ($category instanceof Category) ? $category->id : $category;

        $categories = Category::when($id, fn ($q) => $q->where('id', '!=', $id))
            ->select('id', 'name')
            ->get();

        return [
            'parentCategories' => $categories,
        ];
    }
}
