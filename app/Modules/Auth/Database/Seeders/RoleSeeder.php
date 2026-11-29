<?php

namespace App\Modules\Auth\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Modules\Auth\Models\Role;   // ← import اضافه شد

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => 'admin',          'title' => 'ادمین سیستم', 'scope' => 'platform',          'is_system' => true],
            ['code' => 'school_manager', 'title' => 'مدیر مدرسه',  'scope' => 'school',            'is_system' => true],
            ['code' => 'teacher',        'title' => 'معلم',        'scope' => 'class',             'is_system' => true],
            ['code' => 'student',        'title' => 'دانش‌آموز',   'scope' => 'self',              'is_system' => true],
            ['code' => 'parent',         'title' => 'والدین',      'scope' => 'linked_child',      'is_system' => true],
            ['code' => 'counselor',      'title' => 'مشاور',       'scope' => 'assigned_students', 'is_system' => true],
            ['code' => 'bazaar',         'title' => 'بازار',       'scope' => 'assigned_students', 'is_system' => true],
            ['code' => 'driver',         'title' => 'راننده',      'scope' => 'self',              'is_system' => true],
        ];

        foreach ($roles as $data) {                       // ← کلید حذف شد
            $role = Role::firstOrNew(['code' => $data['code']]);   // ← $data['code']

            if (!$role->exists) {
                $role->id = (string) Str::uuid();
            }

            $role->title     = $data['title'];
            $role->scope     = $data['scope'];
            $role->is_system = true;
            $role->save();
        }
    }
}