<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Nouvelle commande reçue</title>
</head>
<body>
    <h2>Nouvelle commande en attente</h2>

    <p><strong>Client :</strong> {{ $nom }} {{ $prenom }}</p>
    <p><strong>Commande n° :</strong> {{ $commandeId }}</p>
    <p><strong>Montant :</strong> {{ $montant }} FCFA</p>

    <p>Connectez-vous à l’espace d’administration pour consulter les détails.</p>

    <br>
    <p>— Système de notification automatique</p>
</body>
</html>
