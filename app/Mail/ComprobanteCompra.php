<?php

namespace App\Mail;

use App\Models\Compra;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ComprobanteCompra extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Compra $compra) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Comprobante de compra #'.$this->compra->id.' - Nexo');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.comprobante');
    }
}
