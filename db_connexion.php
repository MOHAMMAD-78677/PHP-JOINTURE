<?php
declare(strict_types=1);
?>

<?php
$host="localhost";
$dbname="test";
$user="root";
$password="";
$upload_dir='Assets/Images/Produits/';

//Vérifier l'existence du dossier d'upload
if (!is_dir($upload_dir)){
    //tente de créer le dossier nécessaire
    mkdir($upload_dir,0777,true);
}

try {
    // Instance de la classe PDO + hote + nom de la BDD + encodage des caractères EUROPE + user PhpMyAdmin + MDP PhpMyAdmin
    $bdd_connexion=new PDO ("mysql:host=$host;dbname=$dbname;charset=utf8",$user,$password);
    //debug
    $bdd_connexion->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    //echo de debug
} catch (PDOException $e) {
    //Erreur de connexion à PDO MySQL
    echo "<div class='container alert alert-danger'>Erreur de connexion à PDO MySQL!" .$e->getMessage()."</div>";
exit ();//arrêter le script si la connexion échoue
}
?>