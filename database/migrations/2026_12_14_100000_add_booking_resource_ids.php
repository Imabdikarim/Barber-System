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
        DB::table('shops')->whereNotNull('staff_settings')->chunkById(100, function ($shops): void {
            foreach ($shops as $shop) {
                $settings = json_decode($shop->staff_settings, true, flags: JSON_THROW_ON_ERROR);
                $changed = false;

                foreach (['chairs', 'services'] as $section) {
                    $sectionChanged = false;
                    foreach ($settings[$section]['items'] ?? [] as $index => $item) {
                        if (isset($item['id'])) {
                            continue;
                        }

                        $settings[$section]['items'][$index]['id'] = (string) Str::uuid();
                        $sectionChanged = true;
                    }

                    if ($sectionChanged) {
                        $changed = true;
                        $settings[$section]['version']++;
                    }
                }

                if ($changed) {
                    DB::table('shops')->where('id', $shop->id)->update([
                        'staff_settings' => json_encode($settings, JSON_THROW_ON_ERROR),
                    ]);
                }
            }
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->uuid('chair_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropColumn('chair_id');
        });
    }
};
