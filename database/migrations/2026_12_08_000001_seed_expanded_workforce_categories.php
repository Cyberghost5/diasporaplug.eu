<?php

use App\Models\Category;
use Database\Seeders\CategorySeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        foreach (CategorySeeder::workforceCategories() as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }

    public function down(): void
    {
        Category::whereIn('slug', [
            'plumbers-hvac',
            'electricians',
            'auto-mechanics',
            'painters-decorators',
            'it-software',
            'graphic-branding',
            'photography-video',
            'tutors-language',
            'childcare-nannies',
            'eldercare-nursing',
            'fitness-wellness',
            'accounting-tax',
            'legal-immigration',
            'translation-admin',
            'event-planners',
            'gardening-landscaping',
            'security-stewards',
        ])->delete();
    }
};
