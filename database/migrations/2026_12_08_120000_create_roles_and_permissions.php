<?php

use App\Support\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('group');
            $table->string('label');
            $table->string('kind');
            $table->unsignedInteger('sort');
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->unique(['role_id', 'permission_id']);
        });

        $now = now();
        $rows = [];

        foreach (PermissionCatalog::definitions() as $definition) {
            $rows[] = array_merge($definition, [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('permissions')->upsert(
            $rows,
            ['key'],
            ['group', 'label', 'kind', 'sort', 'updated_at'],
        );

        $superAdminId = DB::table('roles')->insertGetId([
            'name' => 'Super Admin',
            'slug' => 'super_admin',
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $adminId = DB::table('roles')->insertGetId([
            'name' => 'Admin',
            'slug' => 'admin',
            'is_system' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $permissionIds = DB::table('permissions')->pluck('id', 'key');
        $superAdminRows = [];
        $adminRows = [];

        foreach ($permissionIds as $key => $permissionId) {
            $superAdminRows[] = [
                'role_id' => $superAdminId,
                'permission_id' => $permissionId,
            ];

            if (! in_array($key, PermissionCatalog::ADMIN_EXCLUDED, true)) {
                $adminRows[] = [
                    'role_id' => $adminId,
                    'permission_id' => $permissionId,
                ];
            }
        }

        DB::table('role_permission')->insert($superAdminRows);
        DB::table('role_permission')->insert($adminRows);
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
