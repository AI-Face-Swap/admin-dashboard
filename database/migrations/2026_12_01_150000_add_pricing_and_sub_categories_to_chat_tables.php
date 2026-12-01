<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chat_categories')) {
            Schema::table('chat_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('chat_categories', 'point_cost_short')) {
                    $table->unsignedInteger('point_cost_short')->nullable()->after('label_my');
                }
                if (! Schema::hasColumn('chat_categories', 'point_cost_normal')) {
                    $table->unsignedInteger('point_cost_normal')->nullable()->after('point_cost_short');
                }
                if (! Schema::hasColumn('chat_categories', 'point_cost_long')) {
                    $table->unsignedInteger('point_cost_long')->nullable()->after('point_cost_normal');
                }
            });
        }

        if (! Schema::hasTable('chat_sub_categories')) {
            Schema::create('chat_sub_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('chat_category_id')->constrained('chat_categories')->cascadeOnDelete();
                $table->string('key', 60);
                $table->string('label_en', 120);
                $table->string('label_my', 120);
                $table->text('description_en')->nullable();
                $table->text('description_my')->nullable();
                $table->string('icon', 32)->nullable();
                $table->longText('system_prompt_short')->nullable();
                $table->longText('system_prompt_normal')->nullable();
                $table->longText('system_prompt_long')->nullable();
                $table->unsignedInteger('point_cost_short')->nullable();
                $table->unsignedInteger('point_cost_normal')->nullable();
                $table->unsignedInteger('point_cost_long')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_coming_soon')->default(false);
                $table->timestamps();

                $table->unique(['chat_category_id', 'key']);
                $table->index(['chat_category_id', 'is_active', 'sort_order'], 'chat_sub_cat_active_sort_idx');
            });
        }

        if (Schema::hasTable('chat_conversations') && ! Schema::hasColumn('chat_conversations', 'sub_category')) {
            Schema::table('chat_conversations', function (Blueprint $table) {
                $table->string('sub_category', 60)->nullable()->after('category')->index();
            });
        }

        if (Schema::hasTable('chat_messages') && ! Schema::hasColumn('chat_messages', 'sub_category')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->string('sub_category', 60)->nullable()->after('category')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chat_messages') && Schema::hasColumn('chat_messages', 'sub_category')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropColumn('sub_category');
            });
        }

        if (Schema::hasTable('chat_conversations') && Schema::hasColumn('chat_conversations', 'sub_category')) {
            Schema::table('chat_conversations', function (Blueprint $table) {
                $table->dropColumn('sub_category');
            });
        }

        Schema::dropIfExists('chat_sub_categories');

        if (Schema::hasTable('chat_categories')) {
            Schema::table('chat_categories', function (Blueprint $table) {
                $cols = array_filter(
                    ['point_cost_short', 'point_cost_normal', 'point_cost_long'],
                    fn (string $col) => Schema::hasColumn('chat_categories', $col)
                );
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
