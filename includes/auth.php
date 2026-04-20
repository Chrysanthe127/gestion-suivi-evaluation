<?php
declare(strict_types=1);

/**
 * FONCTIONS D'AUTHENTIFICATION
 */

// Démarrer la session sécurisée
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_secure'   => true,
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}

/**
 * Vérifie que l'utilisateur est connecté
 */
function require_login(): void {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /login.php");
        exit();
    }
}

/**
 * Vérifie que l'utilisateur a le rôle requis
 */
function require_role($roles): void {
    require_login();
    
    $allowed_roles = is_array($roles) ? $roles : [$roles];
    
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles, true)) {
        header("Location: /unauthorized.php");
        exit();
    }
}

/**
 * Redirige vers le dashboard approprié
 */
function redirect_to_dashboard(): void {
    if (!isset($_SESSION['role'])) {
        header("Location: /login.php");
        exit();
    }

    $dashboards = [
        'admin_generale' => 'dashboard_admin_generale.php',
        'commissaire_generale' => 'dashboard_commissaire_generale.php',
        'commissaire_adj' => 'dashboard_commissaire_adj.php',
        'enquete' => 'dashboard_enquete.php',
        'taxes' => 'dashboard_taxes.php',
        'douanes' => 'dashboard_douanes.php',
        'services' => 'dashboard_services.php',
        'auditeur' => 'dashboard_auditeur.php',
        'dg' => 'dashboard_dg.php'
    ];

    $dashboard = $dashboards[$_SESSION['role']] ?? 'login.php';
    header("Location: /dashboards/$dashboard");
    exit();
}