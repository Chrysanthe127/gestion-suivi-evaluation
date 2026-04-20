<?php
declare(strict_types=1);

/**
 * FONCTIONS UTILITAIRES
 */

/**
 * Nettoie et sécurise les données
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirection avec message flash
 */
function redirect_with_message(
    string $url,
    string $type,
    string $message,
    int $delay = 0
): void {
    $_SESSION['flash'] = compact('type', 'message');
    
    if ($delay > 0) {
        header("Refresh: $delay; URL=$url");
    } else {
        header("Location: $url");
    }
    exit();
}

/**
 * Affiche les messages flash
 */
function display_flash(): ?string {
    if (empty($_SESSION['flash'])) return null;
    
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    
    $alert_types = [
        'success' => 'alert-success',
        'error' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info'
    ];
    
    $class = $alert_types[$flash['type']] ?? 'alert-info';
    
    return sprintf(
        '<div class="alert %s">%s</div>',
        $class,
        sanitize($flash['message'])
    );
}

/**
 * Formate une date en français
 */
function format_date_fr(
    string $date, 
    bool $with_time = false
): string {
    $format = $with_time ? 'd/m/Y H:i' : 'd/m/Y';
    return date($format, strtotime($date));
}

/**
 * Protection CSRF
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validation email
 */
function is_valid_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}