<?php

namespace App\Modules\Curriculum\Database\Seeders;

use App\Modules\Curriculum\Services\CurriculumService;
use Illuminate\Database\Seeder;

/**
 * داده‌های نمونه‌ی ساختار آموزشی ایران — فقط مقطع، پایه و رشته.
 * درس و فصل توسط ادمین از پنل (یا import CSV در ماژول بانک سوال) اضافه می‌شوند.
 *
 * مقاطع:
 *   - ابتدایی         (requires_field=false)  → پایه‌های ۱ تا ۶
 *   - متوسطه اول      (requires_field=false)  → پایه‌های ۷ تا ۹
 *   - متوسطه دوم      (requires_field=true)   → پایه‌های ۱۰ تا ۱۲ + رشته‌ها
 *   - هنرستان         (requires_field=true)   → پایه‌های ۱۰ تا ۱۲ + رشته‌های فنی/هنر
 *
 * idempotent: از updateOrInsert-style منطق service استفاده نمی‌کند؛
 * برای جلوگیری از تکرار، قبل از insert چک می‌کند.
 */
class EducationalLevelSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(CurriculumService::class);

        $levels = [
            [
                'title' => 'ابتدایی', 'code' => 'primary', 'requires_field' => false, 'sort_order' => 10,
                'grades' => [
                    ['title' => 'پایه اول',  'code' => 'g1', 'sort_order' => 1],
                    ['title' => 'پایه دوم',  'code' => 'g2', 'sort_order' => 2],
                    ['title' => 'پایه سوم',  'code' => 'g3', 'sort_order' => 3],
                    ['title' => 'پایه چهارم','code' => 'g4', 'sort_order' => 4],
                    ['title' => 'پایه پنجم', 'code' => 'g5', 'sort_order' => 5],
                    ['title' => 'پایه ششم',  'code' => 'g6', 'sort_order' => 6],
                ],
            ],
            [
                'title' => 'متوسطه اول', 'code' => 'junior_high', 'requires_field' => false, 'sort_order' => 20,
                'grades' => [
                    ['title' => 'پایه هفتم',  'code' => 'g7', 'sort_order' => 7],
                    ['title' => 'پایه هشتم',  'code' => 'g8', 'sort_order' => 8],
                    ['title' => 'پایه نهم',   'code' => 'g9', 'sort_order' => 9],
                ],
            ],
            [
                'title' => 'متوسطه دوم', 'code' => 'high_school', 'requires_field' => true, 'sort_order' => 30,
                'grades' => [
                    ['title' => 'پایه دهم',     'code' => 'g10', 'sort_order' => 10],
                    ['title' => 'پایه یازدهم',  'code' => 'g11', 'sort_order' => 11],
                    ['title' => 'پایه دوازدهم', 'code' => 'g12', 'sort_order' => 12],
                ],
                'fields' => [
                    ['title' => 'ریاضی و فیزیک', 'code' => 'math_physics', 'sort_order' => 1],
                    ['title' => 'علوم تجربی',    'code' => 'experimental', 'sort_order' => 2],
                    ['title' => 'علوم انسانی',   'code' => 'humanities',   'sort_order' => 3],
                ],
            ],
            [
                'title' => 'هنرستان', 'code' => 'vocational', 'requires_field' => true, 'sort_order' => 40,
                'grades' => [
                    ['title' => 'پایه دهم',     'code' => 'g10', 'sort_order' => 10],
                    ['title' => 'پایه یازدهم',  'code' => 'g11', 'sort_order' => 11],
                    ['title' => 'پایه دوازدهم', 'code' => 'g12', 'sort_order' => 12],
                ],
                'fields' => [
                    ['title' => 'فنی و حرفه‌ای', 'code' => 'technical',      'sort_order' => 1],
                    ['title' => 'کاردانش',       'code' => 'vocational_skill','sort_order' => 2],
                    ['title' => 'هنر',           'code' => 'arts',            'sort_order' => 3],
                ],
            ],
        ];

        foreach ($levels as $levelData) {
            $grades = $levelData['grades'] ?? [];
            $fields = $levelData['fields'] ?? [];
            unset($levelData['grades'], $levelData['fields']);

            $level = $this->findOrCreateLevel($service, $levelData);

            foreach ($grades as $gradeData) {
                $this->findOrCreateGrade($service, $level->id, $gradeData);
            }

            foreach ($fields as $fieldData) {
                $this->findOrCreateField($service, $level->id, $fieldData);
            }
        }
    }

    protected function findOrCreateLevel(CurriculumService $service, array $data)
    {
        $existing = \App\Modules\Curriculum\Models\EducationalLevel::where('code', $data['code'])->first();
        if ($existing) {
            return $existing;
        }
        return $service->createLevel($data);
    }

    protected function findOrCreateGrade(CurriculumService $service, string $levelId, array $data)
    {
        $existing = \App\Modules\Curriculum\Models\Grade::where('educational_level_id', $levelId)->where('code', $data['code'])->first();
        if ($existing) {
            return $existing;
        }
        return $service->createGrade(array_merge($data, ['educational_level_id' => $levelId]));
    }

    protected function findOrCreateField(CurriculumService $service, string $levelId, array $data)
    {
        $existing = \App\Modules\Curriculum\Models\Field::where('educational_level_id', $levelId)->where('code', $data['code'])->first();
        if ($existing) {
            return $existing;
        }
        return $service->createField(array_merge($data, ['educational_level_id' => $levelId]));
    }
}
