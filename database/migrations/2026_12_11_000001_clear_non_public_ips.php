<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['reservations', 'activity_logs'] as $table) {
            DB::table($table)->select('id', 'ip_address')->whereNotNull('ip_address')
                ->chunkById(500, function ($rows) use ($table): void {
                    $ids = $rows->filter(static fn ($row) => filter_var(
                        $row->ip_address,
                        FILTER_VALIDATE_IP,
                        FILTER_FLAG_GLOBAL_RANGE,
                    ) === false)->pluck('id');

                    if ($ids->isNotEmpty()) {
                        DB::table($table)->whereIntegerInRaw('id', $ids)->update(['ip_address' => null]);
                    }
                });
        }
    }

    public function down(): void
    {
        // Cleared addresses cannot be recovered by a rollback.
    }
};
