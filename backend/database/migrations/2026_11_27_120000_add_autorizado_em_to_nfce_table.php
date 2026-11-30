<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nfce', function (Blueprint $table) {
            $table->timestamp('autorizado_em')->nullable()->after('protocolo_autorizacao');
        });
    }

    public function down(): void
    {
        Schema::table('nfce', function (Blueprint $table) {
            $table->dropColumn('autorizado_em');
        });
    }
};
