<?php

if (!function_exists('formatProductDescription')) {

    function formatProductDescription($text)
    {
        if (empty($text)) {
            return '';
        }

        $text = e($text);

        // Ajoute des séparations avant les sections
        $text = preg_replace('/POINTS FORTS/u', "\n\nPOINTS FORTS\n\n", $text);

        $text = preg_replace(
            '/CARACTÉRISTIQUES TECHNIQUES/u',
            "\n\nCARACTÉRISTIQUES TECHNIQUES\n\n",
            $text
        );

        // Sépare les éléments avec ✔ ✔️ ✅
      $text = preg_replace('/(✔️|✔|✅)\s*/u', "\n\n$1 ", $text);
        // Sépare les phrases longues (après un point suivi d'un espace)
        $text = preg_replace('/\.\s+/u', ".\n\n", $text);


     $blocs = preg_split('/\n+/', $text);

        $html = '';

        $listeOuverte = false;


        foreach ($blocs as $bloc) {

            $bloc = trim($bloc);

            if ($bloc == '') {
                continue;
            }


            // Titre Points forts
            if ($bloc == 'POINTS FORTS') {

                if ($listeOuverte) {
                    $html .= '</ul>';
                    $listeOuverte = false;
                }

                $html .= '<h4 class="fw-bold mt-4 mb-3">POINTS FORTS</h4>';

                continue;
            }


            // Titre caractéristiques
            if ($bloc == 'CARACTÉRISTIQUES TECHNIQUES') {

                if ($listeOuverte) {
                    $html .= '</ul>';
                    $listeOuverte = false;
                }

                $html .= '<h4 class="fw-bold mt-4 mb-3">CARACTÉRISTIQUES TECHNIQUES</h4>';

                continue;
            }


            // Gestion des ✔
            if (preg_match('/^(✔️|✔|✅)/u', $bloc)) {

                if (!$listeOuverte) {
                    $html .= '<ul class="product-list">';
                    $listeOuverte = true;
                }

                $html .= '<li>'.$bloc.'</li>';

            }
           else {

    if ($listeOuverte) {
        $html .= '</ul>';
        $listeOuverte = false;
    }


    // Caractéristiques sous forme de tableau
  if (strpos($bloc, ':') !== false) {

    // Liste des champs techniques connus
    $champs = [
        'MARQUE',
        'MODÈLE',
        'TYPE DE PRODUIT',
        'TAILLE DE L\'ÉCRAN',
        'SYSTÈME D\'EXPLOITATION',
        'MÉMOIRE RAM',
        'STOCKAGE INTERNE',
        'CONNECTIVITÉ',
        'APPLICATIONS COMPATIBLES',
        'UTILISATIONS'
    ];


    // Séparer avant chaque champ trouvé
    $pattern = '/('.implode('|', $champs).')\s*:/u';

    $bloc = preg_replace($pattern, '|$1:', $bloc);

    $elements = explode('|', $bloc);


    foreach ($elements as $element) {

        if (strpos($element, ':') !== false) {

            list($titre, $valeur) = explode(':', $element, 2);

            $html .= '
                <div class="caracteristique">
                    <div class="carac-title">'.trim($titre).'</div>
                    <div class="carac-value">'.trim($valeur).'</div>
                </div>
            ';

        }

    }

} else {

        $html .= '<p>'.$bloc.'</p>';

    }

}

        }


        if ($listeOuverte) {
            $html .= '</ul>';
        }


        return $html;
    }
}