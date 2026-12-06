<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->string('sort_name')->default('');
            $table->index(['active', 'sort_name', 'id']);
        });

        DB::table('communities')->orderBy('id')->chunkById(200, function ($communities) {
            foreach ($communities as $community) {
                DB::table('communities')->where('id', $community->id)->update([
                    'sort_name' => Str::lower(Str::ascii($community->name)),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $table->dropIndex(['active', 'sort_name', 'id']);
            $table->dropColumn('sort_name');
        });
    }
};
