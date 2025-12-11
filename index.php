<?php
//inclure la connexion a la BDD
require_once 'db_connexion.php';

//déclaration de variables pour les messages
$error="";
$success="";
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
    <?php 
    //-----requête JOIN COMPLETE-----
    $sql=$bdd_connexion->prepare("
    SELECT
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
    ON pi.image_id = i.image_id

    ORDER BY p.produits_id DESC
    ");

    $sql->execute();
    $produits=$sql->fetchAll(PDO::FETCH_ASSOC);

    //**Initialisation des variables pour éviter undefined**
    $current_id =null;
    $current_row=null;
    $images=[];

    foreach($produits as $row):
        //quand on passe à un autre produit => afficher la carte précédente

        if($current_id!==$row["produits_id"]){
            if($current_id!==null && $current_row!==null){
            //---AFFICHER LA CARTE PRODUIT---
            
            //--Affichage du produit courant--
    
            ?>

<div class="card mb-4 shadow-sm">
    <div class="card-header">
        <h3 class="text-primary"><?= htmlspecialchars($current_row["produit_nom"])?> </h3>
</div>

<div class="card-body">
<p><strong>Description:</strong> <?= nl2br(htmlspecialchars($current_row["produit_description"])) ?></p>
<p><strong>Prix:</strong> <?= number_format($current_row["produit_prix"],2) ?> €</p>
<p><strong>Catégorie:</strong> <?= htmlspecialchars($current_row["category_nom"])??"Non définie" ?></p>
<p><strong>Référence:</strong> <?= htmlspecialchars($current_row["reference_nom"])??"Non définie" ?></p>

<h5 class="mt-3">Images:</h5>

<?php if (!empty($images)): ?>
    <div class="d-flex flex-wrap">
        <?php foreach ($images as $img): ?>
                <img src="<?= $img ?>" width="150" class="me-2 mb-2 border rounded">
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-muted">Aucune image.</div>
<?php endif; ?>

 <a href="details_produits.php?id_produit=<?= $current_row['produits_id'] ?>" class="btn btn-info mt-3">Détails</a>
    </div>
</div>
<?php
            }

        // Réinitialisation pour le nouveau produit
        $current_id = $row["produits_id"];
        $current_row = $row;
        $images = [];
}

    // Ajouter l'image
    if(!empty($row["image"])) {
        $images[] = $row["image"];
    }

endforeach;

// Afficher le dernier produit
if($current_row !== null):
?>
<div class="card mb-4 shadow-sm">
    <div class="card-header">
        <h3 class="text-primary"><?= htmlspecialchars($current_row["produit_nom"]) ?></h3>
    </div>
    <div class="card-body">
        <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($current_row["produit_description"])) ?></p>
        <p><strong>Prix:</strong> <?= number_format($current_row["produit_prix"],2) ?> €</p>
        <p><strong>Catégorie:</strong> <?= htmlspecialchars($current_row["category_nom"]) ?? "Non définie" ?></p>
        <p><strong>Référence:</strong> <?= htmlspecialchars($current_row["reference_nom"]) ?? "Non définie" ?></p>

        <h5 class="mt-3">Images:</h5>
        <?php if(!empty($images)): ?>
            <div class="d-flex flex-wrap">
            <?php foreach($images as $img): ?>
                <img src="<?= $img ?>" width="150" class="me-2 mb-2 border rounded">
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-muted">Aucune image.</div>
        <?php endif; ?>

        <a href="details_produits.php?id_produit=<?= $current_row['produits_id'] ?>" class="btn btn-info mt-3">Détails</a>
    </div>
</div>
<?php endif; ?>

<?php if(empty($produits)): ?>
    <div class="alert alert-warning">Aucun produit trouvé.</div>
<?php endif; ?>

    <a href="ajouter_produit.php" class="btn btn-success">Ajouter produit</a>
</body>
</html>