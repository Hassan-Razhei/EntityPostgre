<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Audio;
use App\Services\EntityManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AudioController extends Controller
{
    protected $manager;

    public function __construct(EntityManagerService $manager)
    {
        $this->manager = $manager;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $audios = Audio::query()->paginate($perPage);

        return response()->json($audios);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->all();
        $data['type'] = 'audio';

        $audio = $this->manager->create($data);

        return response()->json([
            'message' => 'تم إنشاء الملف الصوتي بنجاح',
            'data' => $audio,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Audio $audio): JsonResponse
    {
        return response()->json($audio->load(['tags', 'categories', 'comments']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Audio $audio): JsonResponse
    {
        $this->manager->update($audio, $request->all());

        return response()->json([
            'message' => 'تم تحديث الملف الصوتي بنجاح',
            'data' => $audio,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Audio $audio): JsonResponse
    {
        $this->manager->delete($audio);

        return response()->json([
            'message' => 'تم حذف الملف الصوتي بنجاح',
        ]);
    }
}
