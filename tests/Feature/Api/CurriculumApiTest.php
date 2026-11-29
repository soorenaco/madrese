<?php

namespace Tests\Feature\Api;

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\MembershipRole;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\SchoolMembership;
use App\Modules\Auth\Models\User;
use App\Modules\Curriculum\Models\Chapter;
use App\Modules\Curriculum\Models\EducationalLevel;
use App\Modules\Curriculum\Models\Field;
use App\Modules\Curriculum\Models\Grade;
use App\Modules\Curriculum\Models\Subject;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * تست API ماژول ساختار آموزشی.
 *
 * پوشش:
 *  - احراز هویت (401 بدون توکن)
 *  - کنترل دسترسی مبتنی بر نقش (ادمین می‌نویسد، بقیه فقط می‌خوانند)
 *  - CRUD کامل هر ۵ موجودیت
 *  - اعتبارسنجی (422)
 *  - اعمال قانون requires_field از طریق API
 */
class CurriculumApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    // ───────────── helpers ─────────────

    private function makeUserWithRole(string $roleCode): User
    {
        $user = User::create([
            'mobile_e164'  => '+98912'.random_int(1000000, 9999999),
            'display_name' => 'کاربر '.$roleCode,
            'status'       => 'active',
        ]);

        $school = School::create(['name' => 'مدرسه تست '.Str::random(4), 'status' => 'active']);

        $membership = SchoolMembership::unguarded(fn () => SchoolMembership::create([
            'id'        => (string) Str::uuid(),
            'school_id' => $school->id,
            'user_id'   => $user->id,
            'status'    => 'active',
        ]));

        MembershipRole::unguarded(fn () => MembershipRole::create([
            'membership_id' => $membership->id,
            'role_id'       => Role::where('code', $roleCode)->firstOrFail()->id,
        ]));

        return $user;
    }

    private function actAs(string $roleCode): User
    {
        $user = $this->makeUserWithRole($roleCode);
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeLevel(array $attrs = []): EducationalLevel
    {
        return EducationalLevel::create(array_merge([
            'title'          => 'مقطع '.Str::random(4),
            'code'           => 'lvl_'.Str::random(4),
            'requires_field' => false,
            'sort_order'     => 1,
            'status'         => 'active',
        ], $attrs));
    }

    private function makeGrade(EducationalLevel $level, array $attrs = []): Grade
    {
        return Grade::create(array_merge([
            'educational_level_id' => $level->id,
            'title'                => 'پایه '.Str::random(4),
            'code'                 => 'grd_'.Str::random(4),
            'sort_order'           => 1,
            'status'               => 'active',
        ], $attrs));
    }

    private function makeField(EducationalLevel $level, array $attrs = []): Field
    {
        return Field::create(array_merge([
            'educational_level_id' => $level->id,
            'title'                => 'رشته '.Str::random(4),
            'code'                 => 'fld_'.Str::random(4),
            'sort_order'           => 1,
            'status'               => 'active',
        ], $attrs));
    }

    private function makeSubject(Grade $grade, ?Field $field = null, array $attrs = []): Subject
    {
        return Subject::create(array_merge([
            'grade_id'   => $grade->id,
            'field_id'   => $field?->id,
            'title'      => 'درس '.Str::random(4),
            'code'       => 'sub_'.Str::random(4),
            'sort_order' => 1,
            'status'     => 'active',
        ], $attrs));
    }

    private function makeChapter(Subject $subject, array $attrs = []): Chapter
    {
        return Chapter::create(array_merge([
            'subject_id'  => $subject->id,
            'title'       => 'فصل '.Str::random(4),
            'number'      => 1,
            'description' => null,
            'status'      => 'active',
        ], $attrs));
    }

    // ───────────── احراز هویت ─────────────

    public function test_all_curriculum_routes_require_token(): void
    {
        $this->getJson('/api/v1/curriculum/levels')->assertUnauthorized();
        $this->postJson('/api/v1/curriculum/levels', [])->assertUnauthorized();
    }

    // ───────────── کنترل دسترسی ─────────────

    public function test_admin_can_list_levels(): void
    {
        $this->makeLevel();
        $this->actAs('admin');

        $this->getJson('/api/v1/curriculum/levels')
            ->assertOk()
            ->assertJsonStructure(['data' => ['*' => ['id', 'title', 'code', 'requires_field', 'status']]]);
    }

    public function test_non_admin_cannot_write_but_can_read(): void
    {
        $this->actAs('teacher');

        // خواندن مجاز است
        $this->getJson('/api/v1/curriculum/levels')->assertOk();

        // نوشتن ممنوع است
        $this->postJson('/api/v1/curriculum/levels', ['title' => 'X', 'code' => 'x'])->assertForbidden();
    }

    public function test_student_can_read_curriculum(): void
    {
        $this->actAs('student');
        $this->getJson('/api/v1/curriculum/levels')->assertOk();
        $this->getJson('/api/v1/curriculum/grades')->assertOk();
        $this->getJson('/api/v1/curriculum/subjects')->assertOk();
    }

    // ───────────── مقطع CRUD ─────────────

    public function test_admin_creates_level(): void
    {
        $this->actAs('admin');

        $resp = $this->postJson('/api/v1/curriculum/levels', [
            'title'          => 'هنرستان',
            'code'           => 'vocational',
            'requires_field' => true,
            'sort_order'     => 40,
        ])->assertCreated();

        $this->assertSame('vocational', $resp->json('data.code'));
        $this->assertTrue($resp->json('data.requires_field'));
    }

    public function test_level_store_validates(): void
    {
        $this->actAs('admin');

        $this->postJson('/api/v1/curriculum/levels', ['title' => '', 'code' => 'BAD CODE'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'code']);
    }

    public function test_level_update_and_destroy(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel(['code' => 'to_update']);

        $this->putJson("/api/v1/curriculum/levels/{$level->id}", ['title' => 'ویرایش‌شده', 'code' => 'to_update', 'requires_field' => true])
            ->assertOk()
            ->assertJsonPath('data.requires_field', true);

        $this->deleteJson("/api/v1/curriculum/levels/{$level->id}")->assertNoContent();
        $this->assertDatabaseMissing('educational_levels', ['id' => $level->id]);
    }

    public function test_level_destroy_blocked_with_children(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel();
        $this->makeGrade($level);

        $this->deleteJson("/api/v1/curriculum/levels/{$level->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['level']);
    }

    // ───────────── پایه CRUD ─────────────

    public function test_grade_crud_and_filter(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel();

        $resp = $this->postJson('/api/v1/curriculum/grades', [
            'educational_level_id' => $level->id,
            'title'                => 'پایه دهم',
            'code'                 => 'g10',
        ])->assertCreated();

        $gradeId = $resp->json('data.id');

        // show
        $this->getJson("/api/v1/curriculum/grades/{$gradeId}")->assertOk();

        // filter by level
        $this->getJson("/api/v1/curriculum/grades?educational_level_id={$level->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // update
        $this->putJson("/api/v1/curriculum/grades/{$gradeId}", [
            'educational_level_id' => $level->id,
            'title'                => 'پایه یازدهم',
            'code'                 => 'g11',
        ])->assertOk();

        // destroy
        $this->deleteJson("/api/v1/curriculum/grades/{$gradeId}")->assertNoContent();
    }

    public function test_grade_store_requires_valid_level(): void
    {
        $this->actAs('admin');

        $this->postJson('/api/v1/curriculum/grades', [
            'educational_level_id' => Str::uuid(),
            'title'                => 'X',
            'code'                 => 'x',
        ])->assertStatus(422)->assertJsonValidationErrors(['educational_level_id']);
    }

    // ───────────── رشته CRUD ─────────────

    public function test_field_cannot_be_created_for_level_without_requires_field(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel(['requires_field' => false]);

        $this->postJson('/api/v1/curriculum/fields', [
            'educational_level_id' => $level->id,
            'title'                => 'رشته',
            'code'                 => 'f1',
        ])->assertStatus(422)->assertJsonValidationErrors(['field_id']);
    }

    public function test_field_crud_for_requires_field_level(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel(['requires_field' => true]);

        $resp = $this->postJson('/api/v1/curriculum/fields', [
            'educational_level_id' => $level->id,
            'title'                => 'ریاضی‌فیزیک',
            'code'                 => 'mp',
        ])->assertCreated();

        $fieldId = $resp->json('data.id');

        $this->putJson("/api/v1/curriculum/fields/{$fieldId}", [
            'educational_level_id' => $level->id,
            'title'                => 'علوم تجربی',
            'code'                 => 'exp',
        ])->assertOk();

        $this->deleteJson("/api/v1/curriculum/fields/{$fieldId}")->assertNoContent();
    }

    // ───────────── درس CRUD + قانون requires_field ─────────────

    public function test_subject_requires_field_enforced_via_api(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel(['requires_field' => true]);
        $grade = $this->makeGrade($level);

        $this->postJson('/api/v1/curriculum/subjects', [
            'grade_id' => $grade->id,
            'title'    => 'ریاضی',
            'code'     => 'math',
            // field_id ارسال نشده
        ])->assertStatus(422)->assertJsonValidationErrors(['field_id']);
    }

    public function test_subject_crud_with_field(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel(['requires_field' => true]);
        $grade = $this->makeGrade($level);
        $field = $this->makeField($level);

        $resp = $this->postJson('/api/v1/curriculum/subjects', [
            'grade_id' => $grade->id,
            'field_id' => $field->id,
            'title'    => 'ریاضی',
            'code'     => 'math',
        ])->assertCreated();

        $subjectId = $resp->json('data.id');
        $this->assertSame($field->id, $resp->json('data.field_id'));

        $this->getJson("/api/v1/curriculum/subjects/{$subjectId}")->assertOk();

        $this->deleteJson("/api/v1/curriculum/subjects/{$subjectId}")->assertNoContent();
    }

    public function test_subject_without_field_for_non_requires_level(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel(['requires_field' => false]);
        $grade = $this->makeGrade($level);

        $resp = $this->postJson('/api/v1/curriculum/subjects', [
            'grade_id' => $grade->id,
            'title'    => 'ریاضی',
            'code'     => 'math',
        ])->assertCreated();

        $this->assertNull($resp->json('data.field_id'));
    }

    public function test_subject_destroy_blocked_with_chapters(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel();
        $grade = $this->makeGrade($level);
        $subject = $this->makeSubject($grade);
        $this->makeChapter($subject);

        $this->deleteJson("/api/v1/curriculum/subjects/{$subject->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['subject']);
    }

    // ───────────── فصل CRUD ─────────────

    public function test_chapter_crud(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel();
        $grade = $this->makeGrade($level);
        $subject = $this->makeSubject($grade);

        $resp = $this->postJson('/api/v1/curriculum/chapters', [
            'subject_id'  => $subject->id,
            'title'       => 'فصل اول: مجموعه‌ها',
            'number'      => 1,
            'description' => 'مفاهیم پایه',
        ])->assertCreated();

        $chapterId = $resp->json('data.id');

        $this->putJson("/api/v1/curriculum/chapters/{$chapterId}", [
            'subject_id' => $subject->id,
            'title'      => 'فصل اول ویرایش',
            'number'     => 1,
        ])->assertOk();

        // number تکراری در همان درس
        $this->postJson('/api/v1/curriculum/chapters', [
            'subject_id' => $subject->id,
            'title'      => 'فصل دیگر',
            'number'     => 1,
        ])->assertStatus(422)->assertJsonValidationErrors(['number']);

        $this->deleteJson("/api/v1/curriculum/chapters/{$chapterId}")->assertNoContent();
    }

    public function test_chapter_filter_by_subject(): void
    {
        $this->actAs('admin');
        $level = $this->makeLevel();
        $grade = $this->makeGrade($level);
        $subject = $this->makeSubject($grade);
        $this->makeChapter($subject, ['number' => 1]);
        $this->makeChapter($subject, ['number' => 2]);

        $this->getJson("/api/v1/curriculum/chapters?subject_id={$subject->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
