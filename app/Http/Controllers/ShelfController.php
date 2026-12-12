<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShelfRequest;
use App\Http\Requests\UpdateShelfRequest;
use App\Models\Shelf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * ShelfController - Refactored to inherit EntityController
 */
class ShelfController extends EntityController
{
    // Configuration
    protected function getModelClass(): string
    {
        return Shelf::class;
    }

    protected function getViewPath(): string
    {
        return 'Shelves';
    }

    protected function getRouteName(): string
    {
        return 'shelves';
    }

    protected function getStoreRequestClass(): ?string
    {
        return StoreShelfRequest::class;
    }

    protected function getUpdateRequestClass(): ?string
    {
        return UpdateShelfRequest::class;
    }

    // Customization
    protected function getRelations(): array
    {
        return ['versions.versionable'];
    }

    protected function getWithCount(): array
    {
        return ['versions'];
    }

    protected function getSearchFields(): array
    {
        return ['name', 'shelf_number', 'library_name'];
    }

    protected function getPerPage(): int
    {
        return 12;
    }

    protected function getCreateSuccessMessage(): string
    {
        return 'تم إنشاء الرف بنجاح';
    }

    protected function getUpdateSuccessMessage(): string
    {
        return 'تم تحديث الرف بنجاح';
    }

    protected function getDeleteSuccessMessage(): string
    {
        return 'تم حذف الرف بنجاح';
    }

    protected function getUpdateRedirect(Model $model): RedirectResponse
    {
        return redirect()->route('shelves.index')
            ->with('message', $this->getUpdateSuccessMessage());
    }
}
