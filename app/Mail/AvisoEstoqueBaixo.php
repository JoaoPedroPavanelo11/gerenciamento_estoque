<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class AvisoEstoqueBaixo extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $nome,
        public Collection $acabando,
        public Collection $esgotados,
    ) {}

    public function envelope(): Envelope
    {
        $total = $this->acabando->count() + $this->esgotados->count();

        return new Envelope(
            subject: $total === 1 ? '1 produto precisa de reposição' : "{$total} produtos precisam de reposição",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.estoque-baixo',
            with: ['urlDoEstoque' => url('/produtos?situacao[]=baixo&situacao[]=esgotado')],
        );
    }
}
