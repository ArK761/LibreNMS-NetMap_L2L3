<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Size and colour of own objects (cloud, internet line, ...). */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        $s = Schema::connection($this->connection);
        $s->table('manual_nodes', function (Blueprint $table) use ($s): void {
            if (! $s->hasColumn('manual_nodes', 'width')) {
                $table->unsignedSmallInteger('width')->nullable();
            }
            if (! $s->hasColumn('manual_nodes', 'height')) {
                $table->unsignedSmallInteger('height')->nullable();
            }
            if (! $s->hasColumn('manual_nodes', 'color')) {
                $table->string('color', 7)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('manual_nodes', function (Blueprint $table): void {
            $table->dropColumn(['width', 'height', 'color']);
        });
    }
};
