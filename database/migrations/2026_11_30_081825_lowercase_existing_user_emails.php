<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 数据迁移（非结构迁移）：把存量邮箱统一转为小写，
     * 与 NormalizeEmail 中间件及 User 模型的 email setter 保持同一存储形式。
     *
     * MySQL 默认 ci 排序规则下不可能存在仅大小写不同的两个账号，
     * 因此 LOWER 后不会触发唯一键冲突；SQLite 环境下测试库由 RefreshDatabase 重建，
     * 此迁移对空表为空操作。
     */
    public function up(): void
    {
        DB::table('users')->update(['email' => DB::raw('LOWER(email)')]);
    }

    /**
     * 原始大小写不可恢复，归一化是单向决策；回滚不做任何事。
     */
    public function down(): void
    {
        //
    }
};
