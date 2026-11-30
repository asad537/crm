<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sales hierarchy: a sales agent reports to a team_lead. Simple adjacency pointer
 * (crm_users.team_lead_id -> crm_users.id). Managers see everyone, a team lead sees
 * their own team (agents whose team_lead_id is the lead) plus themselves, a sales
 * agent sees only their own data.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('crm_users', 'team_lead_id')) {
            Schema::table('crm_users', function (Blueprint $table) {
                $table->unsignedBigInteger('team_lead_id')->nullable()->after('role')->index();
                $table->foreign('team_lead_id')->references('id')->on('crm_users')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('crm_users', 'team_lead_id')) {
            Schema::table('crm_users', function (Blueprint $table) {
                $table->dropForeign(['team_lead_id']);
                $table->dropColumn('team_lead_id');
            });
        }
    }
};
