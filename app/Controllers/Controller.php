<?php
/**
 * SmartCampus — Controller de base
 * Toutes les méthodes utiles pour les controllers enfants
 */

namespace App\Controllers;

class Controller
{
    // ─── Rendu de vues ────────────────────────────────────────────────────────

    /**
     * Rendre une vue avec layout
     * @param string $view  ex: 'dashboard/index'
     * @param array  $data  Variables passées à la vue
     * @param string $layout Layout à utiliser (app, auth, super_admin)
     */
    protected function view(string $view, array $data = [], string $layout = 'app'): void
    {
        // Rendre disponibles les variables dans la vue
        extract($data);

        // Capturer le contenu de la vue
        ob_start();
        $viewFile = ROOT . "/resources/views/{$view}.php";

        if (!file_exists($viewFile)) {
            throw new \RuntimeException("Vue introuvable : $viewFile");
        }

        require $viewFile;
        $content = ob_get_clean();

        // Injecter dans le layout
        $layoutFile = ROOT . "/resources/views/layouts/{$layout}.php";

        if (!file_exists($layoutFile)) {
            throw new \RuntimeException("Layout introuvable : $layoutFile");
        }

        require $layoutFile;
    }

    /**
     * Rendre une vue sans layout (pour les partials, modals...)
     */
    protected function partial(string $view, array $data = []): string
    {
        extract($data);
        ob_start();
        require ROOT . "/resources/views/{$view}.php";
        return ob_get_clean();
    }

    // ─── JSON / API ───────────────────────────────────────────────────────────

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    protected function success(mixed $data = null, string $message = 'Succès'): void
    {
        $this->json(['success' => true, 'message' => $message, 'data' => $data]);
    }

    protected function error(string $message, int $status = 400, mixed $data = null): void
    {
        $this->json(['success' => false, 'message' => $message, 'data' => $data], $status);
    }

    // ─── Redirections ─────────────────────────────────────────────────────────

    protected function redirect(string $url): void
    {
        header("Location: $url");
        exit;
    }

    protected function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    protected function redirectWithSuccess(string $url, string $message): void
    {
        $_SESSION['flash_success'] = $message;
        $this->redirect($url);
    }

    protected function redirectWithError(string $url, string $message): void
    {
        $_SESSION['flash_error'] = $message;
        $this->redirect($url);
    }

    // ─── Requête ──────────────────────────────────────────────────────────────

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function inputs(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $data[$key] = $this->input($key);
        }
        return $data;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function isGet(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }

    protected function isAjax(): bool
    {
        return (
            !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        );
    }

    // ─── Sécurité ─────────────────────────────────────────────────────────────

    protected function validateCsrf(): void
    {
        $token = $this->input('_token') ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if (!csrf_verify($token)) {
            if ($this->isAjax()) {
                $this->error('Token CSRF invalide', 403);
            }
            $this->redirectWithError('/dashboard', 'Erreur de sécurité. Veuillez réessayer.');
        }
    }

    /**
     * Valider des champs avec règles simples
     * Règles supportées : required, email, min:n, max:n, numeric, confirmed
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $ruleList = explode('|', $ruleSet);

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && empty($value)) {
                    $errors[$field] = "Le champ $field est requis.";
                    break;
                }
                if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "L'adresse email est invalide.";
                    break;
                }
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (strlen((string) $value) < $min) {
                        $errors[$field] = "Le champ $field doit contenir au moins $min caractères.";
                        break;
                    }
                }
                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (strlen((string) $value) > $max) {
                        $errors[$field] = "Le champ $field ne doit pas dépasser $max caractères.";
                        break;
                    }
                }
                if ($rule === 'numeric' && !is_numeric($value)) {
                    $errors[$field] = "Le champ $field doit être numérique.";
                    break;
                }
                if ($rule === 'confirmed') {
                    $confirm = $data[$field . '_confirmation'] ?? '';
                    if ($value !== $confirm) {
                        $errors[$field] = "La confirmation de $field ne correspond pas.";
                        break;
                    }
                }
            }
        }

        return $errors;
    }

    // ─── Session Flash ────────────────────────────────────────────────────────

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash_' . $type] = $message;
    }

    protected function getFlash(string $type): ?string
    {
        $msg = $_SESSION['flash_' . $type] ?? null;
        unset($_SESSION['flash_' . $type]);
        return $msg;
    }

    // ─── Auth helpers ─────────────────────────────────────────────────────────

    protected function auth(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    protected function authId(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    protected function authRole(): string
    {
        return $_SESSION['user']['role'] ?? '';
    }

    protected function tenantId(): int
    {
        return (int) ($_SESSION['tenant_id'] ?? 0);
    }
}
