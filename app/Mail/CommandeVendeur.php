<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CommandeVendeur extends Mailable
{
    use Queueable, SerializesModels;

    public $fournisseur;
    public $produits;
    public $ref;
    public $totalFournisseur;

    /**
     * Create a new message instance.
     */
    public function __construct($fournisseur, $produits, $ref)
    {
        $this->fournisseur = $fournisseur;
        $this->produits = $produits;
        $this->ref = $ref;

        // Calcul du total des produits de ce fournisseur
        $this->totalFournisseur = $produits->sum(function ($produit) {
            return $produit->prix * $produit->qte;
        });
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Nouvelle commande - ' . $this->ref)
                    ->view('emails.commande-vendeur');
    }
}