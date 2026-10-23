<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">

    <title>Nouvelle commande</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            font-family: Arial, Helvetica, sans-serif;
            color: #333;
        }

        .container {
            width: 100%;
            padding: 30px 0;
        }

        .content {
            width: 90%;
            max-width: 700px;
            margin: auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .header {
            background: #435aa7;
            color: white;
            padding: 25px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .body {
            padding: 30px;
        }

        .commande {
            background: #f7f7f7;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th {
            background: #435aa7;
            color: white;
            padding: 12px 8px;
            text-align: left;
        }

        td {
            padding: 12px 8px;
            border-bottom: 1px solid #eeeeee;
        }

        .text-right {
            text-align: right;
        }

        .total {
            background: #f7f7f7;
            padding: 18px;
            margin-top: 20px;
            text-align: right;
            font-size: 18px;
            font-weight: bold;
        }

        .footer {
            padding: 20px;
            text-align: center;
            color: #777;
            font-size: 13px;
            background: #fafafa;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="content">

        {{-- HEADER --}}
        <div class="header">
            <h1>Nouvelle commande</h1>
        </div>

        <div class="body">

            {{-- Bonjour fournisseur --}}
            <p>
                Bonjour
                <strong>
                    {{ $fournisseur->fournisseur_nom }}
                    {{ $fournisseur->fournisseur_prenom }}
                </strong>,
            </p>

            <p>
                Vous avez reçu une nouvelle commande contenant des produits
                provenant de votre boutique.
            </p>

            {{-- Référence commande --}}
            <div class="commande">

                <strong>Référence de la commande :</strong>

                <br>

                {{ $ref }}

            </div>


            {{-- TABLEAU DES PRODUITS --}}
            <table>

                <thead>

                    <tr>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Prix unitaire</th>
                        <th>Sous-total</th>
                    </tr>

                </thead>

                <tbody>

                    @foreach($produits as $produit)

                        @php
                            $sousTotal = $produit->prix * $produit->qte;
                        @endphp

                        <tr>

                            <td>
                                {{ $produit->designation_fr }}
                            </td>

                            <td>
                                {{ $produit->qte }}
                            </td>

                            <td>
                                {{ number_format($produit->prix, 0, ',', ' ') }}
                                FCFA
                            </td>

                            <td>
                                {{ number_format($sousTotal, 0, ',', ' ') }}
                                FCFA
                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>


            {{-- TOTAL FOURNISSEUR --}}
            <div class="total">

                Total de vos produits :

                <strong>
                    {{ number_format($totalFournisseur, 0, ',', ' ') }}
                    FCFA
                </strong>

            </div>


            <p style="margin-top: 30px;">

                Merci de bien vouloir préparer les produits concernés
                par cette commande.

            </p>

            <p>
                Cordialement,<br>
                <strong>Service commercial</strong>
            </p>

        </div>


        {{-- FOOTER --}}
        <div class="footer">

            Ceci est un message automatique.
            Merci de ne pas répondre directement à cet e-mail.

        </div>

    </div>

</div>

</body>
</html>