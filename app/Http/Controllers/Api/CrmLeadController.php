<?php

namespace App\Http\Controllers\Api;

use App\CrmEmail;
use App\CrmMailAccount;
use App\CrmUser;
use App\EstimateTicket;
use App\Http\Controllers\Controller;
use App\Mail\EstimateQuoteMail;
use App\Mail\LeadWelcomeMail;
use App\Services\EstimatePdfService;
use App\Services\Mail\OutgoingMailService;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CrmLeadController extends Controller
{
    const AGENT_EMAIL = 'sara@myboxprinting.com';

    public function store(Request $request)
    {
        $data = $request->validate([
            'external_lead_id' => 'nullable|string|max:191',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:50',
            'product_name' => 'nullable|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'length' => 'nullable|numeric',
            'width' => 'nullable|numeric',
            'height' => 'nullable|numeric',
            'unit' => 'nullable|string|max:30',
            'stock' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:255',
            'coating' => 'nullable|string|max:255',
            'file_url' => 'nullable|string|max:2048',
            'message' => 'nullable|string|max:10000',
            'subject' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:50',
            'status' => 'nullable|string|max:50',
            'is_spam' => 'nullable|boolean',
            'spam_reason' => 'nullable|string|max:1000',
        ]);

        $workspace = $request->attributes->get('crm_workspace');
        $attributes = [
            'workspace_id' => $workspace->id,
            'external_lead_id' => $data['external_lead_id'] ?? null,
            'source' => $data['source'] ?? $workspace->name,
            'client_name' => $data['name'],
            'client_email' => $data['email'],
            'client_phone' => $data['phone'] ?? null,
            'product_name' => $data['product_name'] ?? 'General Inquiry',
            'quantity' => $data['quantity'] ?? null,
            'length' => $data['length'] ?? null,
            'width' => $data['width'] ?? null,
            'height' => $data['height'] ?? null,
            'unit' => $data['unit'] ?? null,
            'stock' => $data['stock'] ?? null,
            'color' => $data['color'] ?? null,
            'coating' => $data['coating'] ?? null,
            'file_url' => $data['file_url'] ?? null,
            'message' => $data['message'] ?? null,
            'subject' => $data['subject'] ?? ($data['product_name'] ?? 'New website inquiry'),
            'status' => $data['status'] ?? 'New',
            'is_spam' => (bool) ($data['is_spam'] ?? false),
            'spam_reason' => $data['spam_reason'] ?? null,
            'is_rejected' => false,
            'ip_address' => $request->ip(),
        ];

        if (!empty($data['external_lead_id'])) {
            $lead = CrmEmail::withoutGlobalScopes()->firstOrCreate([
                'workspace_id' => $workspace->id,
                'external_lead_id' => $data['external_lead_id'],
            ], $attributes);
            $created = $lead->wasRecentlyCreated;
        } else {
            $lead = CrmEmail::withoutGlobalScopes()->create($attributes);
            $created = true;
        }

        // Only leads from the Alex LIVE CHAT get the automatic emails (not website forms, WhatsApp, health-checks, etc.).
        $isLiveChatLead = ($lead->source === 'premiumboxes-chat')
            || Str::startsWith((string) $lead->external_lead_id, 'livechat2-');
        $notSpam = !(bool) ($data['is_spam'] ?? false);
        $validEmail = (bool) filter_var($lead->client_email, FILTER_VALIDATE_EMAIL);

        // Alex may already have priced this chat: its EstimateTickets carry the chat's external id.
        // Now that we know who the customer is, attach those tickets to the lead and render the quote PDF.
        [$quoteTicket, $quotePdfPath] = $isLiveChatLead ? $this->prepareAlexQuote($lead) : [null, null];
        $quoteEmailed = false;

        // 1) Clean, professional WELCOME email the moment a NEW (non-spam) live-chat lead lands,
        //    delivered through the sales agent's OWN mailbox (Sara) so it is from and replies to her.
        //    No price, no PDF here — that is a separate quote email (owner's rule 2026-12-02).
        if ($created && $isLiveChatLead && $notSpam && $validEmail) {
            try {
                $welcome = new LeadWelcomeMail($lead, $this->agent(), $quoteTicket);
                $via = $this->sendAsAgent($lead, $welcome, "Thanks for reaching out to Premium Boxes \u{2014} I'm here to help!");
                Log::error('Lead welcome email SENT', ['lead_id' => $lead->id, 'to' => $lead->client_email, 'via' => $via]);
            } catch (\Throwable $e) {
                Log::error('Lead welcome email FAILED: ' . $e->getMessage(), ['lead_id' => $lead->id]);
            }
        }

        // 2) Separate, proper PRICE-QUOTE email with the branded PDF + price breakdown, whenever Alex
        //    produced a fresh (not-yet-emailed) quote for this lead — new lead or returning.
        if ($quoteTicket && $quotePdfPath && $notSpam && $validEmail) {
            try {
                $mail = new EstimateQuoteMail($lead, $quoteTicket, $this->agent(), $quotePdfPath);
                $via = $this->sendAsAgent($lead, $mail, $mail->subjectLine(), [$quotePdfPath]);
                Log::error('Lead quote email SENT', ['lead_id' => $lead->id, 'to' => $lead->client_email, 'via' => $via, 'quote' => $quoteTicket->ticket_number]);
                $quoteEmailed = true;
            } catch (\Throwable $e) {
                Log::error('Lead quote email FAILED: ' . $e->getMessage(), ['lead_id' => $lead->id, 'quote' => $quoteTicket->ticket_number]);
            }
        }

        if ($quoteEmailed) {
            EstimateTicket::where('external_lead_id', $lead->external_lead_id)
                ->whereNull('quote_emailed_at')
                ->update(['quote_emailed_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'lead_id' => $lead->id,
            'created' => $created,
        ], $created ? 201 : 200);
    }

    /**
     * Link the chat's Alex estimate tickets to this lead and render the latest one's quote PDF.
     * Returns [EstimateTicket|null, string|null] — nulls when there is nothing (new) to send.
     */
    private function prepareAlexQuote(CrmEmail $lead): array
    {
        if (empty($lead->external_lead_id) || !Schema::hasColumn('estimate_tickets', 'external_lead_id')) {
            return [null, null];
        }
        try {
            $tickets = EstimateTicket::where('external_lead_id', $lead->external_lead_id)->orderByDesc('id')->get();
            if ($tickets->isEmpty()) {
                return [null, null];
            }
            foreach ($tickets as $ticket) {
                $fill = [];
                if (!$ticket->crm_email_id) {
                    $fill['crm_email_id'] = $lead->id;
                }
                if (!$ticket->client_email && $lead->client_email) {
                    $fill['client_email'] = $lead->client_email;
                }
                if ((!$ticket->client_name || $ticket->client_name === 'Website Visitor') && $lead->client_name) {
                    $fill['client_name'] = $lead->client_name;
                }
                if ($fill) {
                    $ticket->forceFill($fill)->save();
                }
            }
            $latest = $tickets->first();
            if ($latest->quote_emailed_at) {
                return [null, null]; // already emailed earlier
            }
            $path = storage_path('app/alex-estimates/' . $latest->ticket_number . '.pdf');
            app(EstimatePdfService::class)->writeQuotePdf($latest->fresh(['options']), $path);
            return [$latest, $path];
        } catch (\Throwable $e) {
            Log::warning('Alex quote prepare failed: ' . $e->getMessage(), ['lead_id' => $lead->id]);
            return [null, null];
        }
    }

    private function agent(): ?CrmUser
    {
        return CrmUser::where('email', self::AGENT_EMAIL)->first();
    }

    /**
     * Send as the agent with ONE short retry: Hostinger's SMTP occasionally closes the connection
     * mid-handshake ("has been closed unexpectedly"); a second attempt a few seconds later goes through.
     */
    private function sendAsAgent(CrmEmail $lead, Mailable $mailable, string $subject, array $attachments = []): string
    {
        try {
            return $this->deliverAsAgent($lead, $mailable, $subject, $attachments);
        } catch (\Throwable $e) {
            Log::warning('Agent mail attempt 1 failed, retrying once', ['to' => $lead->client_email, 'error' => $e->getMessage()]);
            sleep(4);
            return $this->deliverAsAgent($lead, $mailable, $subject, $attachments);
        }
    }

    /**
     * Deliver a mailable to the lead as the sales agent: through her CONNECTED mailbox when it exists
     * (so the copy lands in her CRM "Sent" folder — DB + IMAP append), else via her raw SMTP settings.
     * Returns a short label of the route used, for the log.
     */
    private function deliverAsAgent(CrmEmail $lead, Mailable $mailable, string $subject, array $attachments = []): string
    {
        $agentBox = CrmMailAccount::withoutGlobalScopes()
            ->where('email_address', self::AGENT_EMAIL)->where('is_active', 1)->first();
        if ($agentBox) {
            app(OutgoingMailService::class)->send($agentBox, [
                'to' => $lead->client_email,
                'subject' => $subject,
                'html' => $mailable->render(),
                'crm_email_id' => $lead->id,
                'attachments' => array_values(array_filter($attachments, 'is_file')),
            ]);
            return 'mailbox#' . $agentBox->id;
        }

        // Fallback: no connected mailbox -> agent raw SMTP (will NOT appear in the Sent folder).
        // The mailable attaches the PDF itself on this path.
        $agent = $this->agent();
        $mailer = 'smtp';
        if ($agent && $agent->smtp_host && $agent->email_user && $agent->email_pass) {
            config(['mail.mailers.agent_welcome' => [
                'transport' => 'smtp',
                'host' => $agent->smtp_host,
                'port' => (int) ($agent->smtp_port ?: 587),
                'encryption' => $agent->smtp_encryption ?: 'tls',
                'username' => $agent->email_user,
                'password' => $agent->email_pass,
                'timeout' => 15,
            ]]);
            $mailer = 'agent_welcome';
        }
        Mail::mailer($mailer)->to($lead->client_email)->send($mailable);
        return $mailer;
    }
}
