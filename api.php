<?php
header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS entreprises (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nom VARCHAR(100) NOT NULL,
            secteur VARCHAR(80),
            ville VARCHAR(80),
            site_web VARCHAR(255)
        );
        CREATE TABLE IF NOT EXISTS offres (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            titre VARCHAR(120) NOT NULL,
            type VARCHAR(30) NOT NULL,
            statut VARCHAR(20) NOT NULL,
            description TEXT,
            entreprise_id INTEGER NOT NULL,
            FOREIGN KEY (entreprise_id) REFERENCES entreprises(id) ON DELETE CASCADE
        );
    ");

    $count = $pdo->query("SELECT COUNT(*) FROM entreprises")->fetchColumn();
    if ($count == 0) {
        $pdo->exec("
            INSERT INTO entreprises (nom, secteur, ville, site_web) VALUES
            ('NordTech', 'Développement Web', 'Lille', 'https://nordtech.fr'),
            ('PixelForge', 'Design & UI', 'Villeneuve-d''Ascq', 'https://pixelforge.fr'),
            ('GreenData', 'Data & Cloud', 'Roubaix', 'https://greendata.fr');

            INSERT INTO offres (titre, type, statut, description, entreprise_id) VALUES
            ('Développeur Web Fullstack', 'Stage', 'ouverte', 'Participation au développement d''une application interne PHP/JS.', 1),
            ('Assistant Designer UI/UX', 'Alternance', 'ouverte', 'Création de maquettes sous Figma.', 2),
            ('Analyste Junior SQL', 'Stage', 'clôturée', 'Nettoyage et structuration de bases de données.', 3);
        ");
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur base de données : ' . $e->getMessage()]);
    exit;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

if ($action === 'entreprises' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM entreprises ORDER BY id DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'entreprises' && $method === 'POST') {
    $nom = trim($input['nom'] ?? '');
    if ($nom === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Le nom de l\'entreprise est obligatoire.']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO entreprises (nom, secteur, ville, site_web) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $nom,
        trim($input['secteur'] ?? ''),
        trim($input['ville'] ?? ''),
        trim($input['site_web'] ?? '')
    ]);
    http_response_code(201);
    echo json_encode(['message' => 'Entreprise ajoutée', 'id' => $pdo->lastInsertId()]);
    exit;
}

if ($action === 'offres' && $method === 'GET') {
    $stmt = $pdo->query("
        SELECT o.*, e.nom AS entreprise_nom, e.ville AS entreprise_ville
        FROM offres o
        JOIN entreprises e ON o.entreprise_id = e.id
        ORDER BY o.id DESC
    ");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'offres' && $method === 'POST') {
    $titre = trim($input['titre'] ?? '');
    $type = trim($input['type'] ?? 'Stage');
    $statut = trim($input['statut'] ?? 'ouverte');
    $entreprise_id = (int)($input['entreprise_id'] ?? 0);

    if ($titre === '') {
        http_response_code(400);
        echo json_encode(['error' => 'Le titre de l\'offre est obligatoire.']);
        exit;
    }
    if (!in_array($statut, ['ouverte', 'clôturée'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Le statut doit être ouverte ou clôturée.']);
        exit;
    }

    $check = $pdo->prepare("SELECT id FROM entreprises WHERE id = ?");
    $check->execute([$entreprise_id]);
    if (!$check->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'L\'entreprise sélectionnée n\'existe pas.']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO offres (titre, type, statut, description, entreprise_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$titre, $type, $statut, trim($input['description'] ?? ''), $entreprise_id]);
    http_response_code(201);
    echo json_encode(['message' => 'Offre créée']);
    exit;
}

if ($action === 'toggle_statut' && $method === 'PUT') {
    $id = (int)($_GET['id'] ?? 0);
    $statut = $input['statut'] ?? '';
    if (!in_array($statut, ['ouverte', 'clôturée'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Statut invalide.']);
        exit;
    }
    $stmt = $pdo->prepare("UPDATE offres SET statut = ? WHERE id = ?");
    $stmt->execute([$statut, $id]);
    echo json_encode(['message' => 'Statut mis à jour']);
    exit;
}

if ($action === 'delete_offre' && $method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM offres WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['message' => 'Offre supprimée']);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Route introuvable']);