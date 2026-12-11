<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* A note for manual backups ("Zálohovať teraz"). */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        if (! Schema::connection($this->connection)->hasColumn('layout_history', 'note')) {
            Schema::connection($this->connection)->table('layout_history', function (Blueprint $table): void {
                $table->string('note', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('layout_history', function (Blueprint $table): void {
            $table->dropColumn('note');
        });
    }
};
