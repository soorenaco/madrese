<?php

namespace App\Modules\Curriculum\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Curriculum\Models\Field;
use App\Modules\Curriculum\Requests\FieldRequest;
use App\Modules\Curriculum\Resources\FieldResource;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FieldController extends Controller
{
    public function __construct(
        protected CurriculumService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $fields = $this->service->listFields($request->only(['educational_level_id', 'q', 'status']));

        return FieldResource::collection($fields);
    }

    public function show(Field $field): FieldResource
    {
        $field->load('educationalLevel')->loadCount('subjects');

        return new FieldResource($field);
    }

    public function store(FieldRequest $request): JsonResponse
    {
        $field = $this->service->createField($request->validated());

        return (new FieldResource($field))
            ->response()
            ->setStatusCode(201);
    }

    public function update(FieldRequest $request, Field $field): FieldResource
    {
        return new FieldResource($this->service->updateField($field, $request->validated()));
    }

    public function destroy(Field $field): Response
    {
        $this->service->deleteField($field);

        return response()->noContent();
    }
}
