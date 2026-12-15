<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BoasVindas extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $nome,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Obrigado por usar o Gerenciador de Estoque',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.boas-vindas',
            with: ['urlDoEstoque' => url('/produtos')],
        );
    }
}
