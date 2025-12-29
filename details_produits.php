<?php
require_once 'db_connexion.php';

$error= "";
$success="";
?>

<?php

//Si id n'existe pas
if (!isset ($_GET['produits_id'])){
        die ("L'id du produit est introuvable!");
}

//Récuprer l'id_produit dans l'url et caste en entier => integrer 
$produits_id = (int)$_GET["produits_id"];

//requête SQL pour récupérer les détails du produit
$sql = "SELECT
        p.produits_id,
        p.produit_nom,
        p.produit_description,
        p.produit_prix,
        
        c.category_nom,
        r.reference_nom,
        
        i.image_nom AS image
        
        FROM produits p
        
        LEFT JOIN categories c
                ON p.category_id = c.category_id

        LEFT JOIN produit_references r
                ON p.produit_reference_id = r.reference_id
                
        LEFT JOIN produits_images pi
                ON p.produits_id = pi.produits_id
                
        LEFT JOIN images i
                ON pi.image_id= i.image_id
        WHERE p.produits_id=?
        ORDER BY p.produits_id DESC LIMIT 1";



//Crer une requête préparée pour eviter les injections SQL
$query=$bdd_connexion->prepare($sql);
//debug de l'id_produit concerné
//var_dump($id_produit);
//lié l'id de l'URL à la requête = Bind Params
$query->bindParam(1,$produits_id);
//Executer la requête
$query->execute();
//parcourir le resultat avec la fonction fetch() PHP
$produit=$query -> fetch();

//vérifier si le produit existe
if (!$produit){
        die ("Produit introuvable!");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" href="Assets/CSS/bootstrap.css">
        <title>Document</title>
</head>
<body>
<div class="container">
        <ul class="list-group">
                <li class="list-group-item">ID du produit:<?= $produit["produits_id"] ?></li>
                <li class="list-group-item">Nom du produit:<?= $produit["produit_nom"] ?></li>
                <li class="list-group-item">Description du produit:<?= $produit["produit_description"] ?></li>
                <li class="list-group-item">Prix du produit:<?= $produit["produit_prix"] ?> €</li>
                <?php if (!empty($produit["image"])): ?>
                <li class="list-group-item">
                        <?= var_dump($produit["image"]); ?>
                        <img src="<?= htmlspecialchars($produit["image"])?>" width="200">
                </li>
                <?php endif; ?>
                <li class="list-group-item">
                        <a class="btn btn-info" href="editer_produit.php?produits_id=<?= (int)$produit["produits_id"] ?>">Éditer</a>
                </li>
                <li class="list-group-item">
                        <a class= "btn btn-warning" href="supprimer_produit.php?produits_id=<?= $produit["produits_id"] ?>">Supprimer</a>
                </li>
                <li class="list-group-item">
                        <a class="btn btn-danger" href="index.php">Retour</a>
                </li>
        </ul>
</div>
<?php
?>
</body>
</html>