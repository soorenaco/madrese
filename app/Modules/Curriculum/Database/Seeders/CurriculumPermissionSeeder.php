<?php

namespace App\Modules\Curriculum\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ثبت مجوزهای ماژول ساختار آموزشی و انتساب آن‌ها به نقش‌ها.
 *
 * مجوزها:
 *   - curriculum.manage: ایجاد/ویرایش/حذف مقطع، پایه، رشته، درس، فصل
 *   - curriculum.view:   مشاهده ساختار آموزشی
 *
 * انتساب:
 *   - admin:           manage + view (allow)
 *   - school_manager:  view (allow)
 *   - teacher:         view (allow)
 *   - student:         view (allow)
 *
 * توجه: کنترل دسترسی واقعی در route با middleware role:admin انجام می‌شود
 * (چون ساختار آموزشی سراسری است). این مجوزها برای پشتیبانی از
 * permission:curriculum.manage در آینده و نمایش در پنل مدیریت مجوزها ثبت می‌شوند.
 *
 * نکته فنی: برخلاف الگوی updateOrInsert با id=Str::uuid() در PermissionSeeder
 * (که در اجرای مجدد id را تغییر می‌دهد و FKها را می‌شکند)، اینجا ابتدا چک
 * می‌کنیم تا id موجودیت حفظ شود.
 */
class CurriculumPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['code' => 'curriculum.manage', 'resource' => 'curriculum', 'action' => 'manage', 'description' => 'ایجاد و مدیریت ساختار آموزشی (مقطع/پایه/رشته/درس/فصل)'],
            ['code' => 'curriculum.view',   'resource' => 'curriculum', 'action' => 'view',   'description' => 'مشاهده ساختار آموزشی'],
        ];

        // نقش → [permission_code => effect]
        $matrix = [
            'admin'           => ['curriculum.manage' => 'allow', 'curriculum.view' => 'allow'],
            'school_manager'  => ['curriculum.view' => 'allow'],
            'teacher'         => ['curriculum.view' => 'allow'],
            'student'         => ['curriculum.view' => 'allow'],
        ];

        foreach ($permissions as $p) {
            $existing = DB::table('permissions')->where('code', $p['code'])->first();

            if ($existing) {
                DB::table('permissions')
                    ->where('code', $p['code'])
                    ->update([
                        'resource'    => $p['resource'],
                        'action'      => $p['action'],
                        'description' => $p['description'],
                        'updated_at'  => now(),
                    ]);
                $permissionId = $existing->id;
            } else {
                $permissionId = (string) Str::uuid();
                DB::table('permissions')->insert([
                    'id'          => $permissionId,
                    'code'        => $p['code'],
                    'resource'    => $p['resource'],
                    'action'      => $p['action'],
                    'description' => $p['description'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            // انتساب به نقش‌ها
            foreach ($matrix as $roleCode => $assignments) {
                if (! isset($assignments[$p['code']])) {
                    continue;
                }
                $role = DB::table('roles')->where('code', $roleCode)->first();
                if (! $role) {
                    continue;
                }
                $effect = $assignments[$p['code']];

                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $role->id, 'permission_id' => $permissionId],
                    [
                        'effect'     => $effect,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }
}
