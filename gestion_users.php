<?php
session_start();
include 'db.php';

if ($_SESSION['role'] !== 'admin') {
    header("Location: index.php"); // Redirige les non-admins vers l'accueil
    exit;
}
// SECURITÉ : Si pas admin, on redirige vers l'accueil
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}



// --- LOGIQUE : AJOUTER / MODIFIER ---
if (isset($_POST['action'])) {
    $login = htmlspecialchars($_POST['login']);
    $role = $_POST['role'];
    
    if ($_POST['action'] === 'ajouter') {
        $pass = sha1($_POST['password']); // Utilisation de sha1() selon votre consigne
        $stmt = $pdo->prepare("INSERT INTO utilisateur (login, password, role) VALUES (?, ?, ?)");
        $stmt->execute([$login, $pass, $role]);
    } 
    elseif ($_POST['action'] === 'modifier') {
        $id = (int)$_POST['id'];
        // Si le mot de passe est changé, on le met à jour, sinon on garde l'ancien
        if (!empty($_POST['password'])) {
            $pass = sha1($_POST['password']);
            $stmt = $pdo->prepare("UPDATE utilisateur SET login = ?, password = ?, role = ? WHERE id = ?");
            $stmt->execute([$login, $pass, $role, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE utilisateur SET login = ?, role = ? WHERE id = ?");
            $stmt->execute([$login, $role, $id]);
        }
    }
    header("Location: gestion_users.php");
    exit;
}

// --- LOGIQUE : SUPPRIMER ---
if (isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    // Empêcher l'admin de se supprimer lui-même par erreur
    if ($id !== $_SESSION['user_id']) {
        $stmt = $pdo->prepare("DELETE FROM utilisateur WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: gestion_users.php");
    exit;
}

// --- RÉCUPÉRATION ---
$users = $pdo->query("SELECT * FROM utilisateur ORDER BY id DESC")->fetchAll();
$user_a_modifier = null;
if (isset($_GET['modifier'])) {
    $id = (int)$_GET['modifier'];
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id = ?");
    $stmt->execute([$id]);
    $user_a_modifier = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion Utilisateurs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Administration des Utilisateurs</h1>
            <a href="index.php" class="btn btn-secondary">Retour aux Tâches</a>
        </div>

        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white">
                <?= $user_a_modifier ? "Modifier l'utilisateur" : "Nouvel Utilisateur" ?>
            </div>
            <div class="card-body">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="action" value="<?= $user_a_modifier ? 'modifier' : 'ajouter' ?>">
                    <?php if ($user_a_modifier): ?>
                        <input type="hidden" name="id" value="<?= $user_a_modifier['id'] ?>">
                    <?php endif; ?>

                    <div class="col-md-4">
                        <label class="form-label">Login</label>
                        <input type="text" name="login" class="form-control" required value="<?= $user_a_modifier['login'] ?? '' ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Mot de passe <?= $user_a_modifier ? '(laisser vide pour ne pas changer)' : '' ?></label>
                        <input type="password" name="password" class="form-control" <?= $user_a_modifier ? '' : 'required' ?>>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Rôle</label>
                        <select name="role" class="form-select">
                            <option value="user" <?= isset($user_a_modifier) && $user_a_modifier['role'] == 'user' ? 'selected' : '' ?>>Utilisateur</option>
                            <option value="admin" <?= isset($user_a_modifier) && $user_a_modifier['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>

        <table class="table table-striped table-hover bg-white shadow-sm">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Login</th>
                    <th>Rôle</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['login']) ?></td>
                    <td>
                        <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-info' ?>">
                            <?= $u['role'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <a href="gestion_users.php?modifier=<?= $u['id'] ?>" class="btn btn-sm btn-warning">Modifier</a>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <a href="gestion_users.php?supprimer=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cet utilisateur ?');">Supprimer</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>