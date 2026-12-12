<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Entity;
use App\Models\Publisher;
use App\Services\MediaManagerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * BookController - Highly simplified using EntityController Hooks
 */
class BookController extends EntityController
{
    use Traits\HasEditor;

    // ========================================
    // CONFIGURATION
    // ========================================

    protected function getModelClass(): string
    {
        return Book::class;
    }

    protected function getViewPath(): string
    {
        return 'Books';
    }

    protected function getRouteName(): string
    {
        return 'books';
    }

    protected function getStoreRequestClass(): ?string
    {
        return StoreBookRequest::class;
    }

    protected function getUpdateRequestClass(): ?string
    {
        return UpdateBookRequest::class;
    }

    // Customization
    protected function getRelations(): array
    {
        return ['tags', 'categories', 'authors', 'versions.publisher', 'comments.user'];
    }

    protected function getSearchFields(): array
    {
        return ['title'];
    }

    protected function getSearchRelations(): array
    {
        return ['authors' => ['full_name', 'famous_name']];
    }

    protected function getPerPage(): int
    {
        return 16;
    }

    protected function getFileUploads(): array
    {
        return ['file' => 'books', 'cover' => 'covers'];
    }

    protected function shouldLoadFirstChild(): bool
    {
        return true;
    }

    protected function getCreateSuccessMessage(): string
    {
        return 'تم إنشاء الكتاب بنجاح';
    }

    protected function getUpdateSuccessMessage(): string
    {
        return 'تم تحديث الكتاب بنجاح';
    }

    protected function getDeleteSuccessMessage(): string
    {
        return 'تم حذف الكتاب بنجاح';
    }

    protected function getFormData(): array
    {
        return [
            'authors' => Author::orderBy('full_name')->get(['id', 'full_name']),
            'publishers' => Publisher::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ];
    }

    protected function getSyncableRelations(): array
    {
        return ['categories', 'tags'];
    }

    // ========================================
    // HOOKS
    // ========================================

    /**
     * Use MediaManagerService for persistence
     */
    protected function persistModel(Model $model, array $data, Request $request): void
    {
        /** @var Entity $model */
        $data['type'] = 'book';
        $manager = app(MediaManagerService::class);

        if ($model->exists) {
            $updated = $manager->updateMedia($model, $data);
            $model->setRawAttributes($updated->getAttributes(), true);
        } else {
            $created = $manager->createMedia($data);
            $model->setRawAttributes($created->getAttributes(), true);
            $model->exists = true;
        }
    }
}
