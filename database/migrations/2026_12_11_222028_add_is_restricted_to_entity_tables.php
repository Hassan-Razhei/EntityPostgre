<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * الجداول التي تمثل كيانات يمكن تقييد الوصول إليها.
     *
     * @var array<int, string>
     */
    private array $entityTables = ['books', 'audios', 'videos', 'manuscripts'];

    public function up(): void
    {
        foreach ($this->entityTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->boolean('is_restricted')
                    ->default(false)
                    ->after('status')
                    ->index()
                    ->comment('الكيان مقيد ويحتاج صلاحية استعراض خاصة');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->entityTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('is_restricted');
            });
        }
    }
};
