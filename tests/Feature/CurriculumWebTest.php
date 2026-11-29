<?php

namespace Tests\Feature;

use App\Modules\Auth\Database\Seeders\RoleSeeder;
use App\Modules\Auth\Models\MembershipRole;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\SchoolMembership;
use App\Modules\Auth\Models\User;
use App\Modules\Curriculum\Models\EducationalLevel;
use App\Modules\School\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * تست روابط Web (Inertia) ماژول ساختار آموزشی.
 *
 * پوشش:
 *  - GET /curriculum نمایش پنل برای ادمین/مدیر/معلم
 *  - عدم دسترسی دانش‌آموز و مهمان
 *  - POST ایجاد مقطع توسط ادمین + redirect
 *  - نقش‌های غیرادمین نمی‌توانند بنویسند (403)
 *  - قانون requires_field از طریق فرم Web
 */
class CurriculumWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->withoutVite();
        // جلوگیری از بررسی وجود فایل کامپوننت (محیط تست بدون build vite)
        config(['inertia.testing.ensure_pages_exist' => false]);
    }

    private function makeUserWithRole(string $roleCode): User
    {
        $user = User::create([
            'mobile_e164'  => '+98912'.random_int(1000000, 9999999),
            'display_name' => 'کاربر '.$roleCode,
            'status'       => 'active',
        ]);

        $school = School::create(['name' => 'مدرسه '.Str::random(4), 'status' => 'active']);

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
        $this->actingAs($user);

        return $user;
    }

    // ───────────── مشاهده پنل ─────────────

    public function test_guest_redirected_from_curriculum(): void
    {
        $this->get('/curriculum')->assertRedirect('/login');
    }

    public function test_admin_sees_curriculum_panel(): void
    {
        $this->actAs('admin');
        EducationalLevel::create(['title' => 'ابتدایی', 'code' => 'p', 'requires_field' => false, 'sort_order' => 1]);

        $this->get('/curriculum')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Curriculum/Index')
                ->has('levels')
                ->where('levels.0.code', 'p')
            );
    }

    public function test_teacher_can_view_curriculum(): void
    {
        $this->actAs('teacher');
        $this->get('/curriculum')->assertOk();
    }

    public function test_student_forbidden_from_curriculum_panel(): void
    {
        $this->actAs('student');
        $this->get('/curriculum')->assertForbidden();
    }

    // ───────────── نوشتن (فقط ادمین) ─────────────

    public function test_admin_creates_level_via_web(): void
    {
        $this->actAs('admin');

        $this->post('/curriculum/levels', [
            'title'          => 'هنرستان',
            'code'           => 'vocational',
            'requires_field' => true,
            'sort_order'     => 40,
        ])
            ->assertRedirect(route('panel.curriculum.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('educational_levels', ['code' => 'vocational', 'requires_field' => 1]);
    }

    public function test_teacher_cannot_create_level(): void
    {
        $this->actAs('teacher');

        $this->post('/curriculum/levels', ['title' => 'X', 'code' => 'x'])->assertForbidden();
        $this->assertDatabaseCount('educational_levels', 0);
    }

    public function test_admin_updates_level_via_web(): void
    {
        $this->actAs('admin');
        $level = EducationalLevel::create(['title' => 'L', 'code' => 'l1', 'requires_field' => false, 'sort_order' => 1]);

        $this->put("/curriculum/levels/{$level->id}", [
            'title'          => 'ویرایش',
            'code'           => 'l1',
            'requires_field' => true,
        ])
            ->assertRedirect(route('panel.curriculum.index'));

        $this->assertSame('ویرایش', $level->fresh()->title);
        $this->assertTrue($level->fresh()->requires_field);
    }

    public function test_admin_deletes_level_via_web(): void
    {
        $this->actAs('admin');
        $level = EducationalLevel::create(['title' => 'L', 'code' => 'l1', 'requires_field' => false, 'sort_order' => 1]);

        $this->delete("/curriculum/levels/{$level->id}")
            ->assertRedirect(route('panel.curriculum.index'));

        $this->assertDatabaseMissing('educational_levels', ['id' => $level->id]);
    }

    public function test_level_delete_blocked_with_children_via_web(): void
    {
        $this->actAs('admin');
        $level = EducationalLevel::create(['title' => 'L', 'code' => 'l1', 'requires_field' => false, 'sort_order' => 1]);

        // ساخت پایه فرزند
        $this->post('/curriculum/grades', [
            'educational_level_id' => $level->id,
            'title'                => 'پایه اول',
            'code'                 => 'g1',
        ]);

        $this->delete("/curriculum/levels/{$level->id}")
            ->assertRedirect(route('panel.curriculum.index'))
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('educational_levels', ['id' => $level->id]);
    }

    public function test_web_form_validates_subject_requires_field(): void
    {
        $this->actAs('admin');
        $level = EducationalLevel::create(['title' => 'دبیرستان', 'code' => 'high', 'requires_field' => true, 'sort_order' => 1]);

        // ساخت پایه
        $gradeResp = $this->post('/curriculum/grades', [
            'educational_level_id' => $level->id,
            'title'                => 'دهم',
            'code'                 => 'g10',
        ]);
        $gradeId = EducationalLevel::where('id', $level->id)->first()->grades()->first()->id;

        // درس بدون field_id برای مقطع نیازمند رشته → باید خطای اعتبارسنجی برگرداند
        $this->post('/curriculum/subjects', [
            'grade_id' => $gradeId,
            'title'    => 'ریاضی',
            'code'     => 'math',
        ])
            ->assertRedirect(route('panel.curriculum.index'))
            ->assertSessionHasErrors(['field_id']);
    }

    public function test_admin_creates_full_chain_via_web(): void
    {
        $this->actAs('admin');

        // مقطع (بدون رشته)
        $this->post('/curriculum/levels', ['title' => 'ابتدایی', 'code' => 'primary', 'requires_field' => false, 'sort_order' => 10]);
        $levelId = EducationalLevel::where('code', 'primary')->first()->id;

        // پایه
        $this->post('/curriculum/grades', ['educational_level_id' => $levelId, 'title' => 'پایه اول', 'code' => 'g1']);
        $gradeId = \App\Modules\Curriculum\Models\Grade::where('code', 'g1')->first()->id;

        // درس
        $this->post('/curriculum/subjects', ['grade_id' => $gradeId, 'title' => 'ریاضی', 'code' => 'math']);
        $subjectId = \App\Modules\Curriculum\Models\Subject::where('code', 'math')->first()->id;

        // فصل
        $this->post('/curriculum/chapters', ['subject_id' => $subjectId, 'title' => 'فصل ۱', 'number' => 1]);

        $this->assertDatabaseCount('educational_levels', 1);
        $this->assertDatabaseCount('grades', 1);
        $this->assertDatabaseCount('subjects', 1);
        $this->assertDatabaseCount('chapters', 1);
    }
}
