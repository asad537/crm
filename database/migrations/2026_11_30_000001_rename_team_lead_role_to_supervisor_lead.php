<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Split the old "team_lead" role. The role that used to be called team_lead is actually the
 * estimate-ticket reviewer, so it is renamed to "supervisor_lead". The name "team_lead" is freed
 * up for the new sales hierarchy (manager -> team_lead -> sales agent) added separately.
 * Estimate-ticket column/status names (team_lead_id, team_lead_review, team_lead_open) are left
 * unchanged on purpose - they are internal and now simply hold the supervisor lead's id.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('crm_users')->where('role', 'team_lead')->update(['role' => 'supervisor_lead']);

        if (Schema::hasTable('crm_user_workspace') && Schema::hasColumn('crm_user_workspace', 'role')) {
            DB::table('crm_user_workspace')->where('role', 'team_lead')->update(['role' => 'supervisor_lead']);
        }
    }

    public function down(): void
    {
        DB::table('crm_users')->where('role', 'supervisor_lead')->update(['role' => 'team_lead']);

        if (Schema::hasTable('crm_user_workspace') && Schema::hasColumn('crm_user_workspace', 'role')) {
            DB::table('crm_user_workspace')->where('role', 'supervisor_lead')->update(['role' => 'team_lead']);
        }
    }
};
