<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add two-level hierarchy (parent & child categories) while scoping
     * normalized-name uniqueness per parent so a subcategory may share a name
     * with its parent or with a category under another branch.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('id')
                ->constrained('categories')
                ->restrictOnDelete();

            $table->dropUnique('categories_normalized_name_unique');
            $table->unique(['parent_id', 'normalized_name'], 'categories_parent_normalized_name_unique');
            $table->index(['parent_id', 'is_active', 'name'], 'categories_parent_active_name_index');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex('categories_parent_active_name_index');
            $table->dropUnique('categories_parent_normalized_name_unique');
            $table->dropConstrainedForeignId('parent_id');
            $table->unique('normalized_name', 'categories_normalized_name_unique');
        });
    }
};
