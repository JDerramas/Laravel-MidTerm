<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEX_NAME = 'reservations_payment_reference_unique';

    public function up(): void
    {
        if ($this->hasIndex()) {
            return;
        }

        $this->dedupe();

        try {
            $this->addIndex();
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }

            $this->dedupe();
            $this->addIndex();
        }
    }

    public function down(): void
    {
        if (! $this->hasIndex()) {
            return;
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique(self::INDEX_NAME);
        });
    }

    private function hasIndex(): bool
    {
        return collect(Schema::getIndexes('reservations'))->pluck('name')->contains(self::INDEX_NAME);
    }

    private function addIndex(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->unique(['payment_method', 'payment_reference'], self::INDEX_NAME);
        });
    }

    private function dedupe(): void
    {
        DB::table('reservations')
            ->whereNotNull('payment_reference')
            ->whereRaw('TRIM(payment_reference) = ?', [''])
            ->update(['payment_reference' => null]);

        $duplicates = DB::table('reservations')
            ->select('payment_method', 'payment_reference', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('payment_reference')
            ->groupBy('payment_method', 'payment_reference')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('reservations')
                ->where('id', '!=', $duplicate->keep_id)
                ->where('payment_reference', $duplicate->payment_reference)
                ->when(
                    $duplicate->payment_method === null,
                    fn ($query) => $query->whereNull('payment_method'),
                    fn ($query) => $query->where('payment_method', $duplicate->payment_method)
                )
                ->update(['payment_reference' => null]);
        }
    }
};