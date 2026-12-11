<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Every saved state of the shared map (backup of every change, newest 300 kept). */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        Schema::connection($this->connection)->create('layout_history', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('map', 8);
            $table->unsignedInteger('saved_by')->default(0);   // LibreNMS user who made the change that replaced this state
            $table->string('hash', 32);
            $table->longText('positions')->nullable();
            $table->longText('styles')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['map', 'id']);
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('layout_history');
    }
};
