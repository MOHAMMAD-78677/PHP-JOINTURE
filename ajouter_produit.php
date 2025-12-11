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
  $upload_dir="Assets/Images/Produits/"; //dossier où les images seront stockées

//vérifier l'existence du dossier d'upload
if (!is_dir($upload_dir)){
    //tenter de créer le dossier si nécessaire
    mkdir($upload_dir,0777,true); //créer le dossier avec les permissions appropriées
}

//fonction pour récupérer les catégories
function getCategories($bdd)
{
    $query=$bdd->prepare("SELECT category_id, category_nom FROM categories ORDER BY category_nom ASC");
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}
$categories=getCategories($bdd_connexion);

//---GESTION DU FORMULAIRE D'AJOUT DE PRODUIT---
if(isset($_POST["bouton_ajouter"])){

//démarrage d'une transaction pour garantir l'intégrité des données
$bdd_connexion->beginTransaction();

try{
    //1.nettoyage des données du formulaire
    $produit_nom=trim(htmlspecialchars($_POST['produit_nom']));
    $produit_description=trim(htmlspecialchars($_POST['produit_description']));
    $produit_prix=trim(floatval($_POST['produit_prix']));
    $category_id=intval($_POST['category_id']);
    $reference_nom=trim(htmlspecialchars($_POST['reference_nom']));

    //2.gestion et insertion de la référence
    //vérifier si la référence existe deja (pour la relation 1:1)
    $check_ref=$bdd_connexion->prepare("SELECT reference_id FROM produit_references WHERE reference_nom=?");
    $check_ref->execute([$reference_nom]);
    $ref_row=$check_ref->fetch(PDO::FETCH_ASSOC);

    $produit_reference_id=null;//initialisation de l'id de la référence
if($ref_row){
    //référence existe déjà, récupérer son ID
    $produit_reference_id=$ref_row['reference_id'];
}else{
    //référence n'existe pas, l'insérer
    //correction de la syntaxe SQL (parenthèses autour de la colonne)
    $insert_ref=$bdd_connexion->prepare("INSERT INTO produit_references (reference_nom) VALUES (?)");
    $insert_ref->execute([$reference_nom]);

    //récupérer l'ID de la référence insérée
    $produit_reference_id=$bdd_connexion->lastInsertId();
}
//Vérification critique (si l'AUTO_INCREMENT est désactivé)
if (empty($produit_reference_id)|| $produit_reference_id==0){
    //Ceci interceptera l'erreur 1452 si reference n'est pas A.I ou si l'insertion a échoué
    throw new Exception("Erreur de BDD : l'ID de référence n'a pas été généré ou est nul. Vérifiez l'AUTO_INCREMENT.");
}
//3.insertion du produit (utilise l'ID entier de la référence)
$sql_prod="INSERT INTO produits (produit_nom, produit_description, produit_prix, category_id, produit_reference_id) VALUES (?,?,?,?,?)";

$query_prod=$bdd_connexion->prepare($sql_prod);
$query_prod->execute ([
    $produit_nom, 
    $produit_description, 
    $produit_prix, 
    $category_id, 
    $produit_reference_id //Utilisation de l'ID entier (INT)
]);

// Récupérer l'ID du produit nouvekkelent insés=ré
$produits_id=$bdd_connexion->lastInsertId();

// 4.gestion de l'upload de l'image et de la relation n:m
if(isset($_FILES['produits_images']) && !empty($_FILES['produits_images']['name'][0])){
    $files=$_FILES['produits_images'];
    $total_files=count($files['name']);

    for ($i=0; $i<$total_files; $i++){
        $file_name=$files['name'][$i];
        $file_tmp=$files['tmp_name'][$i];
        $file_error=$files['error'][$i];

        //vérification des erreurs d'upload
        if($file_error===0){
            $extension=pathinfo($file_name, PATHINFO_EXTENSION);
            //créer un nom unique pour éviter les conflits et sécurisé pour le fichier
            $new_file_name=uniqid('img_', true).".".$extension;
            $destination=$upload_dir.$new_file_name;

            //déplacer le fichier vers le dossier d'upload
            if(move_uploaded_file($file_tmp,$destination)){
               
                //a.insertion dans la table produit_images
                $image_path=$destination;
                $insert_image=$bdd_connexion->prepare("INSERT INTO images (image_nom) VALUES (?)");
                $insert_image->execute ([$image_path]);
                $image_id=$bdd_connexion->lastInsertId();
            
                //b. Inserttion du lien (n:m) dans produit_image_lien
                $insert_link=$bdd_connexion->prepare("INSERT INTO produits_images (produits_id, image_id) VALUES (?,?)");
                $insert_link->execute ([$produits_id, $image_id]);
            }
        }   
}
}
//si tout s'est bien passé, on valid ela trasnsaction
$bdd_connexion->commit();

//redirection après succès
header('location:index.pgp?success=add');
exit();
} catch (Exception $e){
    //en cas d'erreur, annuler la transaction
    $bdd_connexion->rollBack();
    echo "<div class='container alert alert-danger mt-3'>Erreur critique (SQL):" . $e->getMessage(). "</div>";
} catch (PDOException $e){
    //en cas d'erreur de logique (comme l'ID manquant)
    $bdd_connexion->rollBack();
    echo "<div class='container alert alert-danger mt-3'>Erreur de logique:" . $e->getMessage(). "</div>";
}}
  ?>

<header>
    <nav>
<?php require_once "navbar.php"?>
    </nav>
</header>
<div class="container w-50 shadow rounded p-3"
    <h1 class="text-warning">Ajouter un produit</h1>

    <form action="" method="POST" enctype="multipart/form-data">
        <h2 class="text-secondary">Informations Produit</h2>

    <div class="mt-3">
        <label for="produit_nom">Nom du produit</label>
        <input type="text" name="produit_nom" id="produit_nom" placeholder="Nom du produit" class="form-control" required>
    </div>

    <div class="mt-3">
        <label for="produit_description">Description du produit</label>
        <textarea rows="5" name="produit_description" id="produit_description" class="form-control" required></textarea>
    </div>

    <div class="mt-3">
        <label for="prix_produit">Prix du produit</label>
        <input type="number" step="0.01" name="produit_prix" id="produit_prix" placeholder="Prix du produit" class="form-control" required>
    </div>

    <div class="mt-3">
        <label for="reference_nom">Référence (saisie Admin)</label>
        <input type="text" name="reference_nom" id="reference_nom" placeholder="Ex: REF-ABC-123" class="form-control" required>
    </div>

    <div class="mt-3">
        <label for="produit_category">Catégorie</label>
        <select name="category_id" id="category_id" class="form control" required>
            <option value="">--Choisir une catégorie--</option>
            <?php foreach($categories as $cat): ?>
                <option value="<?= $cat['category_id'] ?>">
                    <?= htmlspecialchars($cat['category_nom']) ?>
                </option>
                <?php endforeach; ?>
        </select>
    </div>

    <h2 class="text-secondary mt-5">Gestion des images</h2>
    <div class="mt-3"
        <label for="produits_images">Images du produit (format .jpg, .png)</label>
        <input type="file" name="produits_images[]" id="produits_images" class="form-control" multiple accept="image/*" required>
    </div>
    
    <br>
    <button type="submit" name="bouton_ajouter" class="btn btn-success">Ajouter le produit</button>
    <a href="index.php" class="btn btn-danger">Retour</a>
    </form>
</div>
</body>
</html>