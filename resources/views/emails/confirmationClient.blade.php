<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Confirmation de commande</title>
</head>
<body>
    <h2>Bonjour {{ $nom }} {{ $prenom }},</h2>
    <p>Votre commande n° <strong>{{ $commandeId }}</strong> a bien été enregistrée.</p>
    <p>Montant : <strong>{{ $montant }} FCFA</strong></p>
    <p>Nous vous contacterons sous peu pour la suite.</p>
    <br>
    <p>Merci pour votre confiance,<br>{{ config('app.name') }}</p>
</body>
</html>
