<?php

namespace App\Modules\Curriculum\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Curriculum\Models\EducationalLevel;
use App\Modules\Curriculum\Requests\EducationalLevelRequest;
use App\Modules\Curriculum\Resources\EducationalLevelResource;
use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EducationalLevelController extends Controller
{
    public function __construct(
        protected CurriculumService $service,
    ) {}

    /** فهرست مقاطع تحصیلی (قابل مشاهده برای همه‌ی کاربران واردشده). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $levels = $this->service->listLevels($request->only(['q', 'status']));

        return EducationalLevelResource::collection($levels);
    }

    public function show(EducationalLevel $level): EducationalLevelResource
    {
        $level->loadCount(['grades', 'fields']);

        return new EducationalLevelResource($level);
    }

    /** ایجاد مقطع جدید (فقط ادمین — middleware در route). */
    public function store(EducationalLevelRequest $request): JsonResponse
    {
        $level = $this->service->createLevel($request->validated());

        return (new EducationalLevelResource($level))
            ->response()
            ->setStatusCode(201);
    }

    public function update(EducationalLevelRequest $request, EducationalLevel $level): EducationalLevelResource
    {
        $updated = $this->service->updateLevel($level, $request->validated());

        return new EducationalLevelResource($updated);
    }

    public function destroy(EducationalLevel $level): Response
    {
        $this->service->deleteLevel($level);

        return response()->noContent();
    }
}
