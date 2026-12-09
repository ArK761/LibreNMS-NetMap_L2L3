<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Manual L2 links (node <-> node with ports) and manual L3 subnets. A node ref is "d:<device_id>" or "m:<manual_nodes.id>". */
return new class extends Migration
{
    protected $connection = 'netmap';

    public function up(): void
    {
        Schema::connection($this->connection)->create('manual_links', function (Blueprint $table): void {
            $table->id();
            $table->string('a_node', 32);
            $table->string('a_port', 64)->nullable();
            $table->string('b_node', 32);
            $table->string('b_port', 64)->nullable();
            $table->string('kind', 16)->default('access');   // access | trunk | lag
            $table->string('vlans', 255)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        Schema::connection($this->connection)->create('manual_subnets', function (Blueprint $table): void {
            $table->id();
            $table->string('node', 32);                       // router / firewall the subnet hangs on
            $table->string('cidr', 18);                       // IPv4 only, e.g. 10.0.5.0/24
            $table->string('ip', 15)->nullable();             // interface address on that node
            $table->unsignedSmallInteger('vlan')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('manual_subnets');
        Schema::connection($this->connection)->dropIfExists('manual_links');
    }
};
