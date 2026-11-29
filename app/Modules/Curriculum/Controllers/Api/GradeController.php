<?php

namespace App\Modules\Curriculum\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Curriculum\Models\Grade;
use App\Modules\Curriculum\Requests\GradeRequest;
use App\Modules\Curriculum\Resources\GradeResource;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class GradeController extends Controller
{
    public function __construct(
        protected CurriculumService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $grades = $this->service->listGrades($request->only(['educational_level_id', 'q', 'status']));

        return GradeResource::collection($grades);
    }

    public function show(Grade $grade): GradeResource
    {
        $grade->load('educationalLevel')->loadCount('subjects');

        return new GradeResource($grade);
    }

    public function store(GradeRequest $request): JsonResponse
    {
        $grade = $this->service->createGrade($request->validated());

        return (new GradeResource($grade))
            ->response()
            ->setStatusCode(201);
    }

    public function update(GradeRequest $request, Grade $grade): GradeResource
    {
        return new GradeResource($this->service->updateGrade($grade, $request->validated()));
    }

    public function destroy(Grade $grade): Response
    {
        $this->service->deleteGrade($grade);

        return response()->noContent();
    }
}
