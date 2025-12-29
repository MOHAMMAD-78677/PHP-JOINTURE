<?php 
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors','1');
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
//--securité : vérifier l'ID --
if (!isset($_GET["produits_id"])){
    die("Aucun produit sélectionné!");
}
//Récupérer l'ID du produit dans l'URL grâce à la super globale $_GET["id_produit"]
$produits_id=(int)$_GET["produits_id"];

//récupérer les catégories
$categories=$bdd_connexion->query("SELECT * FROM categories ORDER BY category_nom")->fetchAll(PDO::FETCH_ASSOC);

//récupérer le produit
$sql_prod="SELECT p.*, r.reference_nom
            FROM produits p
            LEFT JOIN produit_references r
            ON p.produit_reference_id=r.reference_id
            WHERE p.produits_id=?";
$stmt=$bdd_connexion->prepare($sql_prod);
$stmt->execute([$produits_id]);
$produit=$stmt->fetch(PDO::FETCH_ASSOC);

if (!$produit) die ("Produit introuvable!");   

//Récupérer les images
$sql_img="SELECT images.image_id, images.image_nom
        FROM images
        INNER JOIN produits_images pi ON pi.image_id=images.image_id
        WHERE pi.produits_id=?";

$stmt_img=$bdd_connexion->prepare($sql_img);
$stmt_img->execute([$produits_id]);
$images=$stmt_img->fetchAll(PDO::FETCH_ASSOC);

//formulaire traitement
if (isset($_POST["bouton_modifier"])){

    $bdd_connexion->beginTransaction();

    try{
        //nettoyer les champs
        $nom=trim(htmlspecialchars($_POST["produit_nom"]));
        $desc=trim(htmlspecialchars($_POST["produit_description"]));
        $prix=floatval($_POST["produit_prix"]);
        $cat=intval($_POST["category_id"]);
        $reference=trim(htmlspecialchars($_POST["reference_nom"]));

        //vérifier ou créer la reference
        $stmt=$bdd_connexion->prepare("SELECT reference_id FROM produit_references WHERE reference_nom=?");
        $stmt->execute([$reference]);
        $ref=$stmt->fetch(PDO::FETCH_ASSOC);

        if ($ref){
            $ref_id=$ref["reference_id"];
        }else {
            $insert=$bdd_connexion->prepare("INSERT INTO produit_references (reference_nom) VALUES (?)");
            $insert->execute([$reference]);
            $ref_id=$bdd_connexion->lastInsertId();
        }

        //mettre à jour le produit
        $update=$bdd_connexion->prepare("UPDATE produits SET produit_nom=?, produit_description=?, produit_prix=?, category_id=?, produit_reference_id=? WHERE produits_id=?");
        $update->execute([$nom, $desc, $prix, $cat, $ref_id, $produits_id]);

        //supression des images selectionnées
        if (!empty($_POST["delete_images"])){
            foreach ($_POST["delete_images"] as $img_id){

            //supprimer la relation n:m
                $bdd_connexion->prepare("DELETE FROM produits_images WHERE produits_id=?")->execute([$produits_id,$img_id]);

            //vérifier si elle est sur d'autre
                $stmt=$bdd_connexion->prepare("SELECT COUNT(*) FROM produits_images WHERE image_id=?");
                $stmt->execute([$img_id]);
                $count=$stmt->fetchColumn();

                if ($count==0){//si l'image est n'est plus utilisée par d'autres produits
                    //supprimer l'image de BDD
                    $bdd_connexion->prepare("DELETE FROM images WHERE image_id=?")->execute([$img_id]);

            //récupérer chemin de l'image -> supprimer le fichier physique
                $stmt=$bdd_connexion->prepare("SELECT image_nom FROM images WHERE image_id=?");
                $stmt->execute([$img_id]);
                $file=$stmt->fetchColumn();

                if ($file && file_exists($file)) unlink ($file);//supprimer le fichier du serveur

                }
            }
        }

    //Ajouter des nouvelles images
    if (!empty($_FILES["produits_images"]["name"][0])){
        $files=$_FILES["produits_images"];

        for ($i=0; $i<count($files["name"]); $i++){

            $ext=pathinfo($files["name"][$i], PATHINFO_EXTENSION);
            if (!in_array(strtolower($ext), ["jpg", "jpeg", "png", "gif"])) {
                die ("Format d'image non supporté.");
            }
            $new_name=uniqid("img_",true).".".$ext;
            $dest=$upload_dir.$new_name;

            if (move_uploaded_file($files["tmp_name"][$i], $dest)){

                $bdd_connexion->prepare("INSERT INTO images (image_nom) VALUES (?)")->execute([$dest]);
                $image_id=$bdd_connexion->lastInsertId();

                $bdd_connexion->prepare("INSERT INTO produits_images (produits_id, image_id) VALUES (?,?)")->execute([$produits_id, $image_id]);
            }
        }
    }


$bdd_connexion->commit();
echo "<div class='alert alert-success'>Produit modifié avec succès!</div>";
//redirection vers la page de détails du produit
header ("Location: details_produits.php?produits_id=$produits_id&success=edit");
exit();
} catch (Exception $e){
    $bdd_connexion->rollBack();
    echo "<div class='alert alert-danger'>Erreur :" . $e->getMessage() . "</div>";
}
}
    ?>

    <form method="post" enctype="multipart/form-data">
        <label>Nom du produit:</label>
        <input type="text" name="produit_nom" class="form-control" value="<?= htmlspecialchars($produit["produit_nom"]) ?>" required>

        <label>Description:</label>
        <textarea name="produit_description" class="form-control" rows=""><?= htmlspecialchars($produit["produit_description"]) ?></textarea>

        <label>Prix:</label>
        <input type="number" step="0.01" name="produit_prix" class="form-control" value="<?= ($produit["produit_prix"]) ?>" required>

        <label>Référence</label>
        <input type="text" name="reference_nom" class="form-control" value="<?= htmlspecialchars($produit["reference_nom"]) ?>" required>

        <label>Catégorie:</label>
        <select name="category_id" class="form-control">
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat["category_id"] ?>" <?= $cat["category_id"] == $produit["category_id"] ? "selected" : "" ?>>
                    <?= htmlspecialchars($cat["category_nom"]) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <h3 class="mt-4">Images actuelles:</h3>
        
        <?php foreach ($images as $img):?>
            <div class="mb-2">
                <img src="<?= $img["image_nom"] ?>" width="100">
                <label>
                    <input type="checkbox" name="delete_images[]" value="<?= (int)$img["image_id"] ?>">
                    Supprimer
                </label>
            </div>
        <?php endforeach; ?>

    
        <label class="mt-3">Ajouter de nouvelles images:</label>
        <input type="file" name="produits_images[]" class="form-control-file" multiple accept="image/*">

        <button type="submit" name="bouton_modifier"class="btn btn-success mt-4">Mettre à jour</button>
        <a href="details_produits.php?produits_id=<?= (int)$produits_id ?>" class="btn btn-danger mt-4">Annuler</a>
    </form>
</body>
</html>