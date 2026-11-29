<?php

namespace App\Modules\Curriculum\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Curriculum\Models\Chapter;
use App\Modules\Curriculum\Requests\ChapterRequest;
use App\Modules\Curriculum\Resources\ChapterResource;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ChapterController extends Controller
{
    public function __construct(
        protected CurriculumService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $chapters = $this->service->listChapters($request->only(['subject_id', 'q', 'status']));

        return ChapterResource::collection($chapters);
    }

    public function show(Chapter $chapter): ChapterResource
    {
        $chapter->load('subject');

        return new ChapterResource($chapter);
    }

    public function store(ChapterRequest $request): JsonResponse
    {
        $chapter = $this->service->createChapter($request->validated());

        return (new ChapterResource($chapter))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ChapterRequest $request, Chapter $chapter): ChapterResource
    {
        return new ChapterResource($this->service->updateChapter($chapter, $request->validated()));
    }

    public function destroy(Chapter $chapter): Response
    {
        $this->service->deleteChapter($chapter);

        return response()->noContent();
    }
}
