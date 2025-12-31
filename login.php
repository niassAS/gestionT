<?php
session_start();
include 'db.php';

// Si l'utilisateur est déjà connecté, on le redirige vers l'index
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$erreur = "";

if (isset($_POST['valider'])) {
    $login = htmlspecialchars($_POST['login']);
    $password = sha1($_POST['password']); // Hachage sha1()

    if (!empty($login) && !empty($password)) {
        // Vérification dans la base de données
        $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE login = ? AND password = ?");
        $stmt->execute([$login, $password]);
        $user = $stmt->fetch();

        if ($user) {
            // Création de la session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['login']   = $user['login'];
            $_SESSION['role']    = $user['role'];

            header("Location: index.php");
            exit;
        } else {
            $erreur = "Login ou mot de passe incorrect.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Gestion de Tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-secondary">

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow-lg mt-5">
                    <div class="card-header bg-dark text-white text-center">
                        <h4>Authentification</h4>
                    </div>
                    <div class="card-body">
                        
                        <?php if ($erreur): ?>
                            <div class="alert alert-danger"><?= $erreur ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Nom d'utilisateur</label>
                                <input type="text" name="login" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mot de passe</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" name="valider" class="btn btn-primary w-100">
                                Se connecter
                            </button>
                        </form>

                    </div>
                </div>
                <p class="text-center mt-3 text-white-50 small">
                    Note : Utilisez vos identifiants administrateur ou utilisateur.
                </p>
            </div>
        </div>
    </div>

</body>
</html>