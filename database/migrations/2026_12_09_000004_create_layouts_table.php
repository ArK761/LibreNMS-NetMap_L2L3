<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Saved node positions, one row per user and map (l2 | l3). */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        Schema::connection($this->connection)->create('layouts', function (Blueprint $table): void {
            $table->unsignedInteger('user_id');
            $table->string('map', 8);
            $table->longText('positions');                    // JSON {nodeId: {x, y}}
            $table->timestamps();
            $table->primary(['user_id', 'map']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('layouts');
    }
};
