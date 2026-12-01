<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public string $table_name;

    function __construct(){
        $this->table_name = config('everylogs.table_name');
    }

    /**
     * Run the migrations.
     */
    public function up(): void {

        Schema::create($this->table_name, function (Blueprint $table){
            $table->id();

            // Tracing & Identity
            $table->uuid('request_id')->nullable()->index();
            $table->nullableMorphs('causer');

            // Client & Device
            $table->ipAddress('ip_address')->nullable();
            $table->string('os', 50)->nullable();
            $table->string('device', 50)->nullable();
            $table->string('client_type', 50)->nullable();
            $table->string('client_name', 100)->nullable();
            $table->string('client_version', 50)->nullable();
            $table->text('useragent')->nullable();
 
            // Geolocation
            $table->string('location')->nullable();
            $table->json('geolocation')->nullable();

            // Routing & Subject Model
            $table->string('method', 10)->index();
            $table->string('event', 50)->nullable();
            $table->text('url')->nullable();
            $table->string('path')->nullable()->index();
            $table->string('route')->nullable()->index();
            $table->string('locale', 15)->nullable();
            $table->string('time_zone', 64)->nullable();
            
            // Response & Performance
            $table->unsignedSmallInteger('status')->index();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->decimal('memory_mb', 8, 2)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists($this->table_name);
    }
};