<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Initialize transaction sequences from existing transactions
        $transactions = DB::table('transactions')
            ->where('invoice_number', 'LIKE', 'INV-%')
            ->get(['invoice_number', 'created_at']);

        $transactionSequences = [];
        foreach ($transactions as $t) {
            $date = date('Y-m-d', strtotime($t->created_at));
            $parts = explode('-', $t->invoice_number);
            $seq = (int) end($parts);

            if (! isset($transactionSequences[$date]) || $seq > $transactionSequences[$date]) {
                $transactionSequences[$date] = $seq;
            }
        }

        foreach ($transactionSequences as $date => $seq) {
            DB::table('invoice_sequences')->insert([
                'type' => 'transaction',
                'date' => $date,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Initialize stock_in sequences from existing stock_ins
        $stockIns = DB::table('stock_ins')
            ->where('invoice_number', 'LIKE', 'SI-%')
            ->get(['invoice_number', 'created_at']);

        $stockInSequences = [];
        foreach ($stockIns as $s) {
            $date = date('Y-m-d', strtotime($s->created_at));
            $parts = explode('-', $s->invoice_number);
            $seq = (int) end($parts);

            if (! isset($stockInSequences[$date]) || $seq > $stockInSequences[$date]) {
                $stockInSequences[$date] = $seq;
            }
        }

        foreach ($stockInSequences as $date => $seq) {
            DB::table('invoice_sequences')->insert([
                'type' => 'stock_in',
                'date' => $date,
                'sequence' => $seq,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('invoice_sequences')->truncate();
    }
};
