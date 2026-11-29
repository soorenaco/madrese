<?php

namespace App\Modules\Curriculum\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Curriculum\Models\Subject;
use App\Modules\Curriculum\Requests\SubjectRequest;
use App\Modules\Curriculum\Resources\SubjectResource;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SubjectController extends Controller
{
    public function __construct(
        protected CurriculumService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $subjects = $this->service->listSubjects(
            $request->only(['grade_id', 'field_id', 'educational_level_id', 'q', 'status'])
        );

        return SubjectResource::collection($subjects);
    }

    public function show(Subject $subject): SubjectResource
    {
        $subject->load(['grade', 'field'])->loadCount('chapters');

        return new SubjectResource($subject);
    }

    public function store(SubjectRequest $request): JsonResponse
    {
        $subject = $this->service->createSubject($request->validated());

        return (new SubjectResource($subject))
            ->response()
            ->setStatusCode(201);
    }

    public function update(SubjectRequest $request, Subject $subject): SubjectResource
    {
        return new SubjectResource($this->service->updateSubject($subject, $request->validated()));
    }

    public function destroy(Subject $subject): Response
    {
        $this->service->deleteSubject($subject);

        return response()->noContent();
    }
}
