<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    public $data; // Les données du formulaire

    /**
     * Crée une nouvelle instance du mailable.
     *
     * @param array $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Construit le message.
     *
     * @return $this
     */
    public function build()
    {
        $this->from('econtact@gmail.com', 'E-commerce')
		            ->subject('Nouveau message de contact')
                    ->view('emails.contact') // On va créer cette vue ensuite
                    ->with('data', $this->data);
    }
}
