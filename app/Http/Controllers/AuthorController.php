<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Models\Author;

/**
 * AuthorController - Refactored to use EntityController Hooks
 */
class AuthorController extends EntityController
{
    // Configuration
    protected function getModelClass(): string
    {
        return Author::class;
    }

    protected function getViewPath(): string
    {
        return 'Authors';
    }

    protected function getRouteName(): string
    {
        return 'authors';
    }

    protected function getStoreRequestClass(): ?string
    {
        return StoreAuthorRequest::class;
    }

    protected function getUpdateRequestClass(): ?string
    {
        return UpdateAuthorRequest::class;
    }

    // Customization
    protected function getRelations(): array
    {
        return ['books', 'videos', 'audios', 'manuscripts'];
    }

    protected function getWithCount(): array
    {
        return ['books', 'videos', 'audios', 'manuscripts'];
    }

    protected function getSearchFields(): array
    {
        return ['full_name', 'famous_name', 'bio'];
    }

    protected function getPerPage(): int
    {
        return 12;
    }

    protected function getCreateSuccessMessage(): string
    {
        return 'تم إضافة المؤلف بنجاح';
    }

    protected function getUpdateSuccessMessage(): string
    {
        return 'تم تحديث بيانات المؤلف بنجاح';
    }

    protected function getDeleteSuccessMessage(): string
    {
        return 'تم حذف المؤلف بنجاح';
    }
}
