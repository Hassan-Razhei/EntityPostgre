<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreManuscriptRequest;
use App\Http\Requests\UpdateManuscriptRequest;
use App\Models\Author;
use App\Models\Category;
use App\Models\Entity;
use App\Models\Manuscript;
use App\Models\Publisher;
use App\Services\MediaManagerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ManuscriptController - Highly simplified using EntityController Hooks
 */
class ManuscriptController extends EntityController
{
    use Traits\HasEditor;

    // Configuration
    protected function getModelClass(): string
    {
        return Manuscript::class;
    }

    protected function getViewPath(): string
    {
        return 'Manuscripts';
    }

    protected function getRouteName(): string
    {
        return 'manuscripts';
    }

    protected function getStoreRequestClass(): ?string
    {
        return StoreManuscriptRequest::class;
    }

    protected function getUpdateRequestClass(): ?string
    {
        return UpdateManuscriptRequest::class;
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
        return ['file' => 'manuscripts', 'cover' => 'covers'];
    }

    protected function shouldLoadFirstChild(): bool
    {
        return true;
    }

    protected function getCreateSuccessMessage(): string
    {
        return 'تم إنشاء المخطوطة بنجاح';
    }

    protected function getUpdateSuccessMessage(): string
    {
        return 'تم تحديث المخطوطة بنجاح';
    }

    protected function getDeleteSuccessMessage(): string
    {
        return 'تم حذف المخطوطة بنجاح';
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

    /**
     * Hook: Use MediaManagerService for persistence
     */
    protected function persistModel(Model $model, array $data, Request $request): void
    {
        /** @var Entity $model */
        $data['type'] = 'manuscript';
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

    /**
     * View manuscript in the immersive sandbox
     */
    public function sandbox(Manuscript $manuscript): Response
    {
        $manuscript->load(['children' => fn ($q) => $q->orderBy('order')]);

        $siblings = [];
        if ($manuscript->work_code) {
            $siblings = Manuscript::where('work_code', $manuscript->work_code)
                ->where('id', '!=', $manuscript->id)
                ->with(['children' => fn ($q) => $q->orderBy('order')])
                ->get();
        }

        return Inertia::render('Technologies/Manuscripter/Sandbox', [
            'manuscript' => $manuscript,
            'siblings' => $siblings,
        ]);
    }
}
