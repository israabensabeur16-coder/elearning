<?php
declare(strict_types=1);
require_once __DIR__ . '/api/config.php';

try {
    $pdo = db();
    $sessionUser = validate_active_session($pdo);
    if (!$sessionUser) {
        http_response_code(401);
        exit('Session expirée ou invalidée : veuillez vous reconnecter.');
    }
    $userId = (int)$sessionUser['id'];
    $role   = (string)$sessionUser['role'];

    $type = (string)($_GET['type'] ?? 'course');
    $id   = (int)($_GET['id'] ?? 0);

    if ($id <= 0) {
        http_response_code(400);
        exit('Paramètre invalide.');
    }

    if ($type === 'course') {
        $q = $pdo->prepare(
            "SELECT c.id, c.module_id, c.original_name, c.stored_name, c.mime_type, c.is_active,
                    COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM courses c
             JOIN modules m ON m.id = c.module_id
             WHERE c.id = ? LIMIT 1"
        );
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            http_response_code(404);
            exit('Cours introuvable.');
        }

        if ($role === 'etudiant') {
            if ((int)($row['is_active'] ?? 1) !== 1) {
                http_response_code(403);
                exit('Accès refusé : ce cours a été désactivé par l’administration.');
            }
            $qe = $pdo->prepare("SELECT 1 FROM module_enrollments WHERE module_id = ? AND student_id = ? LIMIT 1");
            $qe->execute([(int)$row['module_id'], $userId]);
            if (!$qe->fetch()) {
                http_response_code(403);
                exit('Accès refusé : vous devez être inscrit à ce module pour télécharger ce cours.');
            }
        } elseif ($role === 'enseignant') {
            if ((int)($row['module_owner_id'] ?? 0) !== $userId) {
                http_response_code(403);
                exit('Accès refusé : ce cours appartient au module d’un autre enseignant.');
            }
        } elseif ($role !== 'admin') {
            http_response_code(403);
            exit('Accès refusé.');
        }

        $filePath = __DIR__ . '/uploads/cours/' . basename((string)$row['stored_name']);
        $downloadName = basename((string)$row['original_name']);
        $mime = (string)($row['mime_type'] ?: 'application/octet-stream');
    } elseif ($type === 'submission') {
        $q = $pdo->prepare(
            "SELECT s.id, s.student_id, s.original_name, s.stored_name,
                    COALESCE(m.enseignant_id, m.teacher_id) AS module_owner_id
             FROM assignment_submissions s
             JOIN assignments a ON a.id = s.assignment_id
             JOIN modules m ON m.id = a.module_id
             WHERE s.id = ? LIMIT 1"
        );
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            http_response_code(404);
            exit('Fichier rendu introuvable.');
        }

        if ($role === 'etudiant' && (int)$row['student_id'] !== $userId) {
            http_response_code(403);
            exit('Accès refusé.');
        } elseif ($role === 'enseignant' && (int)($row['module_owner_id'] ?? 0) !== $userId) {
            http_response_code(403);
            exit('Accès refusé : cette remise appartient au module d’un autre enseignant.');
        } elseif (!in_array($role, ['admin', 'enseignant', 'etudiant'], true)) {
            http_response_code(403);
            exit('Accès refusé.');
        }

        $filePath = __DIR__ . '/uploads/submissions/' . basename((string)$row['stored_name']);
        $downloadName = basename((string)$row['original_name']);
        $mime = 'application/octet-stream';
    } elseif ($type === 'timetable') {
        if (!in_array($role, ['admin', 'enseignant', 'etudiant'], true)) {
            http_response_code(403);
            exit('Accès refusé.');
        }
        $q = $pdo->prepare("SELECT id, original_name, stored_name, mime_type FROM timetables WHERE id = ? LIMIT 1");
        $q->execute([$id]);
        $row = $q->fetch();
        if (!$row) {
            http_response_code(404);
            exit('Emploi du temps introuvable.');
        }

        $filePath = __DIR__ . '/uploads/timetables/' . basename((string)$row['stored_name']);
        $downloadName = basename((string)$row['original_name']);
        $mime = (string)($row['mime_type'] ?: 'application/pdf');
    } else {
        http_response_code(400);
        exit('Type inconnu.');
    }

    if (!is_file($filePath)) {
        http_response_code(404);
        exit('Fichier introuvable sur le serveur.');
    }

    $inlineRequested = isset($_GET['inline']) && $_GET['inline'] === '1';
    $previewMimes = ['application/pdf', 'video/mp4', 'audio/mpeg', 'audio/mp3'];
    $disposition = ($inlineRequested && in_array(strtolower($mime), $previewMimes, true)) ? 'inline' : 'attachment';

    $safeName = str_replace(['"', "\r", "\n"], '', $downloadName);
    session_write_close();
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($filePath));
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
    header('Accept-Ranges: bytes');
    header('X-Content-Type-Options: nosniff');
    readfile($filePath);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Erreur serveur lors du téléchargement.');
}
