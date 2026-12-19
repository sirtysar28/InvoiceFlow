<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus unique constraint `unique_notification_per_day` (invoice_id + days_before_due + channel).
 *
 * Constraint ini tidak memperhitungkan kolom `type`, sehingga:
 * - Log reminder/tagihan WA (days_before_due = 0, channel whatsapp) membuat insert
 *   log BUKTI LUNAS (type=paid, days_before_due = 0, channel whatsapp) gagal
 *   dengan error 1062 Duplicate entry → UniqueConstraintViolationException.
 * - Kirim ulang tagihan/lunasan yang sah juga ikut terblokir.
 *
 * Catatan MySQL (error 1553): index unique ini ikut menopang foreign key `invoice_id`,
 * jadi kita buat dulu index biasa pada `invoice_id`, baru drop unique-nya.
 *
 * Penjagaan duplikasi cukup di level aplikasi:
 * - Cron reminder: cek NotificationLog::where(invoice_id, days_before_due)->exists().
 * - Kirim manual: throttle anti dobel-klik di InvoiceController::sendWaViaFonnte().
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat index biasa pengganti penopang FK `invoice_id` (wajib sebelum drop unique).
        Schema::table('notification_logs', function ($table) {
            $table->index('invoice_id', 'notification_logs_invoice_id_index');
        });

        // 2. Baru aman untuk drop unique constraint.
        Schema::table('notification_logs', function ($table) {
            $table->dropUnique('unique_notification_per_day');
        });
    }

    public function down(): void
    {
        // 0. Bersihkan baris duplikat (pertahankan yang terbaru per grup) agar
        //    unique constraint bisa dibuat kembali tanpa error 1062.
        $deleted = DB::table('notification_logs as nl')
            ->join('notification_logs as newer', function ($join) {
                $join->on('nl.invoice_id', '=', 'newer.invoice_id')
                    ->on('nl.days_before_due', '=', 'newer.days_before_due')
                    ->on('nl.channel', '=', 'newer.channel')
                    ->whereColumn('nl.id', '<', 'newer.id');
            })
            ->delete();

        // 1. Kembalikan unique constraint (kembali menopang FK `invoice_id`).
        Schema::table('notification_logs', function ($table) {
            $table->unique(['invoice_id', 'days_before_due', 'channel'], 'unique_notification_per_day');
        });

        // 2. Hapus index biasa yang sudah tidak diperlukan.
        Schema::table('notification_logs', function ($table) {
            $table->dropIndex('notification_logs_invoice_id_index');
        });
    }
};
