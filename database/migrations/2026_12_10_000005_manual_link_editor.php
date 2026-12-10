<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Manual links drawn by the user (plain link or port-channel with member ports) and per-user look of the links. */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        $s = Schema::connection($this->connection);
        $s->table('manual_links', function (Blueprint $table) use ($s): void {
            if (! $s->hasColumn('manual_links', 'map')) {
                $table->string('map', 8)->default('l2');
            }
            if (! $s->hasColumn('manual_links', 'a_ports')) {
                $table->text('a_ports')->nullable();          // JSON list of member ports (port-channel)
            }
            if (! $s->hasColumn('manual_links', 'b_ports')) {
                $table->text('b_ports')->nullable();
            }
            if (! $s->hasColumn('manual_links', 'speed')) {
                $table->unsignedBigInteger('speed')->nullable(); // bit/s of the whole link
            }
            if (! $s->hasColumn('manual_links', 'label')) {
                $table->string('label', 64)->nullable();       // port-channel name, e.g. Po5
            }
        });
        $s->table('layouts', function (Blueprint $table) use ($s): void {
            if (! $s->hasColumn('layouts', 'styles')) {
                $table->longText('styles')->nullable();        // JSON {edgeId: {shape, bend, width, color, dash, arrows, label, nolabel}}
            }
        });
    }

    public function down(): void
    {
        $s = Schema::connection($this->connection);
        $s->table('manual_links', function (Blueprint $table): void {
            $table->dropColumn(['map', 'a_ports', 'b_ports', 'speed', 'label']);
        });
        $s->table('layouts', function (Blueprint $table): void {
            $table->dropColumn('styles');
        });
    }
};
