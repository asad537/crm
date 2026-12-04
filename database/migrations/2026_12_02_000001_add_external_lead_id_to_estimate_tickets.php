<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Alex (live chat) prices a conversation BEFORE the customer has shared name + email, so the
    // estimate ticket cannot be linked to a lead yet. Remember the chat's external id on the ticket
    // so the lead API can attach the ticket (and email its quote PDF) the moment the lead lands.
    public function up(): void
    {
        Schema::table('estimate_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('estimate_tickets', 'external_lead_id')) {
                $table->string('external_lead_id', 191)->nullable()->index()->after('crm_email_id');
            }
            if (!Schema::hasColumn('estimate_tickets', 'quote_emailed_at')) {
                $table->timestamp('quote_emailed_at')->nullable()->after('completed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('estimate_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('estimate_tickets', 'quote_emailed_at')) {
                $table->dropColumn('quote_emailed_at');
            }
            if (Schema::hasColumn('estimate_tickets', 'external_lead_id')) {
                $table->dropIndex(['external_lead_id']);
                $table->dropColumn('external_lead_id');
            }
        });
    }
};
