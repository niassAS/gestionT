<?php
    session_start();
    include 'db.php';

// Protection : rediriger si non connecté
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    $role = $_SESSION['role'];
    $user_id = $_SESSION['user_id'];

// AJOUTER : On lie la tâche à l'utilisateur actuel
    if (isset($_POST['action']) && $_POST['action'] === 'ajouter') {
        $stmt = $pdo->prepare("INSERT INTO tache (titre, description, statut, id_user) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['titre'], $_POST['description'], $_POST['statut'], $user_id]);
        header("Location: index.php");
    }

// RÉCUPÉRER LISTE : Admin voit tout, User voit le sien
    if ($role === 'admin') {
        $taches = $pdo->query("SELECT tache.*, utilisateur.login FROM tache JOIN utilisateur ON tache.id_user = utilisateur.id")->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM tache WHERE id_user = ?");
        $stmt->execute([$user_id]);
        $taches = $stmt->fetchAll();
    }


// 1. AJOUTER
    if (isset($_POST['action']) && $_POST['action'] === 'ajouter') {
        extract($_POST); // extract sert à transformer les clés du tableau en variables

        $titre = $_POST['titre'];
        $description = $_POST['description'];
        $statut = $_POST['statut'];

        $s = "INSERT INTO  tache(titre, description, statut) VALUES(?, ?, ?) ";

        $ss = $pdo->prepare($s);
        $ss->execute([$titre, $description, $statut]);
        header("Location: index.php");
        exit;
}

// 2.  SUPPRIMER
if (isset($_GET['supprimer'])) {
    $id_tache = (int)$_GET['supprimer'];
    $id_user_session = $_SESSION['user_id'];

    if ($_SESSION['role'] === 'admin') {
        // L'admin peut supprimer n'importe quel ID
        $stmt = $pdo->prepare("DELETE FROM tache WHERE id = ?");
        $stmt->execute([$id_tache]);
    } else {
        // L'utilisateur ne peut supprimer que si l'ID de la tâche ET son ID correspondent
        $stmt = $pdo->prepare("DELETE FROM tache WHERE id = ? AND id_user = ?");
        $stmt->execute([$id_tache, $id_user_session]);
    }
  
    header("Location: index.php");
    exit;
}

// 3. RÉCUPÉRER POUR MODIFIER
    $tache_a_modifier = null;

    if (isset($_GET['modifier'])) {
        $id = (int)$_GET['modifier'];
        $stmt = $pdo->prepare("SELECT * FROM tache WHERE id = ?");
        $stmt->execute([$id]);
        $tache_a_modifier = $stmt->fetch();
    }

// 4. MODIFIER
    if (isset($_POST['action']) && $_POST['action'] === 'modifier') {
        $titre = htmlspecialchars($_POST['titre']);
        $description = htmlspecialchars($_POST['description']);
        $statut = htmlspecialchars($_POST['statut']);

        if ($_POST['action'] === 'modifier' && isset($_POST['id'])) {
        // REQUÊTE DE MISE À JOUR
            $id = (int)$_POST['id'];
            $sql = "UPDATE tache SET titre = :t, description = :d, statut = :s WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':t'  => $titre,
                ':d'  => $description,
                ':s'  => $statut,
                ':id' => $id
            ]);
    }
    header("Location: index.php");
    exit;
    }

// 5. RÉCUPÉRER LISTE DES TACHES
    $taches = $pdo->query("SELECT * FROM tache ORDER BY id ASC")->fetchAll();


// On récupère le rôle et l'ID de la personne connectée
$role_connecte = $_SESSION['role'];
$id_connecte = $_SESSION['user_id'];

if ($role_connecte === 'admin') {
    // L'ADMIN voit TOUT
    // On fait une jointure pour savoir à qui appartient chaque tâche
    $sql = "SELECT tache.*, utilisateur.login 
            FROM tache 
            JOIN utilisateur ON tache.id_user = utilisateur.id 
            ORDER BY tache.id DESC";
    $taches = $pdo->query($sql)->fetchAll();
} else {
    // L'UTILISATEUR simple ne voit que les siennes
    // On utilise un paramètre (?) pour la sécurité
    $sql = "SELECT * FROM tache WHERE id_user = ? ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_connecte]);
    $taches = $stmt->fetchAll();
}