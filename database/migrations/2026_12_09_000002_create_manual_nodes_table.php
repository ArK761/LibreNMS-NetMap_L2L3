<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Manual nodes: devices that are not in LibreNMS or have no config (e.g. a Kerio firewall). */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        Schema::connection($this->connection)->create('manual_nodes', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 128);
            $table->string('kind', 16)->default('switch');   // switch | firewall | router | other
            $table->string('ip', 45)->nullable();
            $table->unsignedInteger('device_id')->nullable(); // LibreNMS devices.device_id if it exists there
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('manual_nodes');
    }
};
