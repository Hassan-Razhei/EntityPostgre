<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\EntityContentService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BookContentOrderController extends Controller
{
    public function __construct(private EntityContentService $contentService) {}

    /**
     * Reorder content items.
     * Expected payload: { "items": [{ "id": "...", "order": 1, "parent_id": "..." }, ...] }
     */
    public function update(Request $request, Book $book): JsonResponse
    {
        Gate::authorize('update', $book);

        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|uuid',
            'items.*.order' => 'required|integer',
            'items.*.parent_id' => 'nullable|uuid',
        ]);

        try {
            $this->contentService->updateOrder($book, $request->input('items'));
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() === '23514') {
                return response()->json([
                    'message' => 'The requested order would create an invalid content tree.',
                ], 409);
            }

            return response()->json([
                'message' => 'Unable to update the content order.',
            ], 422);
        }

        return response()->json(['message' => 'Order updated successfully']);
    }
}
