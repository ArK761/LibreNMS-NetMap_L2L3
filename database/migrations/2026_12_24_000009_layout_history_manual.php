<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Backups also hold the manual links and own objects (JSON). NULL = an older backup without them. */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        if (! Schema::connection($this->connection)->hasColumn('layout_history', 'manual')) {
            Schema::connection($this->connection)->table('layout_history', function (Blueprint $table): void {
                $table->longText('manual')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('layout_history', function (Blueprint $table): void {
            $table->dropColumn('manual');
        });
    }
};
