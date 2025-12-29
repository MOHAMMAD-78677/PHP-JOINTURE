<?php 
declare(strict_types=1);
require_once "db_connexion.php";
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
//requête SQL methode delete + id de url a binder (lié)
$sql="DELETE FROM `produits` WHERE produits_id=?";
//La requête préparée pour éviter les injection SQL
$query=$bdd_connexion->prepare($sql);
if (!isset($_GET["produits_id"])){
    die("l'id du produit est introuvable");
}
//Recuperer l'ID du produit dans URL Grâce à la super globale $_GET ["id_produit"]
$produits_id=(int)$_GET["produits_id"];
//Lié les paramètres = id du produit de l'url a la variable de la requête préparée => "DELETE FROM `produits` WHERE produits_id=?"
$query->bindParam(1,$produits_id);

//Executer la requête
try {
    //si ça marche => on appel un javascript + une redirdection PHP
    $query->execute();
    ?>

    <script>
        alert("Confirmer la suppression du produit:<?=  $produits_id ?>");
        window.location.href="index.php"; //redirection JS
    </script>

<?php
} catch (PDOException $e){
    echo "Erreur de la suppression du produit!" .$e->getMessage();
}

?>    
</body>
</html>