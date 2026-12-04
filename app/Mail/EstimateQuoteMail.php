<?php

namespace App\Mail;

use App\CrmEmail;
use App\CrmUser;
use App\EstimateTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * "Your approximate quote" email for a price Alex gave in the live chat, with the quote PDF attached.
 * Sent when the welcome email did not already carry the PDF (e.g. the lead existed before the estimate).
 * Shown as coming from the sales agent (Sara), same pattern as LeadWelcomeMail.
 */
class EstimateQuoteMail extends Mailable
{
    use Queueable, SerializesModels;

    public $lead;
    public $ticket;
    public $agent;
    public $pdfPath;
    public $clientName;
    public $agentName;
    public $agentEmail;
    public $brandName = 'Premium Boxes';
    public $website = 'thepremiumboxes.com';
    public $quoteQty = 0;
    public $quoteUnit = 0.0;
    public $quoteTotal = 0.0;
    public $specs = [];

    public function __construct(CrmEmail $lead, EstimateTicket $ticket, ?CrmUser $agent = null, $pdfPath = null)
    {
        $this->lead       = $lead;
        $this->ticket     = $ticket;
        $this->agent      = $agent;
        $this->pdfPath    = $pdfPath;
        $this->clientName = trim((string) $lead->client_name) ?: 'there';
        $this->agentName  = $agent->name ?? 'Sara';
        $this->agentEmail = $agent->email ?? 'sara@myboxprinting.com';

        $option = $ticket->options()->orderBy('id')->first();
        if ($option) {
            $this->quoteQty   = (int) $option->quantity;
            $this->quoteTotal = (float) $option->total_price;
            $this->quoteUnit  = (float) ($option->unit_price ?: ($this->quoteQty > 0 ? $this->quoteTotal / $this->quoteQty : 0));
        }

        $size = trim((string) $ticket->finish_size);
        $this->specs = array_filter([
            'Box style' => $ticket->product_style,
            'Size'      => $size !== '' ? $size . ' ' . ($ticket->unit ?: 'in') : null,
            'Material'  => $ticket->stock,
            'Printing'  => $ticket->printing,
            'Finish'    => $ticket->lamination,
            'Quantity'  => $this->quoteQty ? number_format($this->quoteQty) . ' boxes' : null,
        ]);
    }

    public function subjectLine(): string
    {
        return "Your approximate quote from {$this->brandName} \u{2014} Quote # {$this->ticket->ticket_number}";
    }

    public function build()
    {
        $fromAddress = $this->agentEmail ?: (config('mail.from.address') ?: 'support@myboxprinting.com');

        $mail = $this
            ->from($fromAddress, $this->agentName . ' — ' . $this->brandName)
            ->replyTo($this->agentEmail ?: $fromAddress, $this->agentName)
            ->subject($this->subjectLine())
            ->view('crm.emails.estimate_quote');

        if ($this->pdfPath && is_file($this->pdfPath)) {
            $mail->attach($this->pdfPath, [
                'as'   => 'Quote-' . $this->ticket->ticket_number . '.pdf',
                'mime' => 'application/pdf',
            ]);
        }

        return $mail;
    }
}
