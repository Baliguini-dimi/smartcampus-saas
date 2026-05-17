<?php
/**
 * SmartCampus — Chargeur .env
 * Charge les variables depuis le fichier .env
 * sans dépendance externe (pas de vlucas/phpdotenv)
 */

class Env
{
    private static bool $loaded = false;

    public static function load(string $path): void
    {
        if (self::$loaded) return;

        $file = rtrim($path, '/') . '/.env';

        if (!file_exists($file)) {
            throw new RuntimeException(
                ".env introuvable dans : $path\n" .
                "Copiez .env.example en .env et configurez vos valeurs."
            );
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            // Ignorer les commentaires
            if (str_starts_with(trim($line), '#')) continue;

            if (!str_contains($line, '=')) continue;

            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);

            // Retirer les guillemets
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
                putenv("$key=$value");
                $_ENV[$key]    = $value;
                $_SERVER[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    /**
     * Récupère une variable d'env avec valeur par défaut
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        // Convertir les types
        return match (strtolower($value)) {
            'true', '(true)'   => true,
            'false', '(false)' => false,
            'null', '(null)'   => null,
            'empty', '(empty)' => '',
            default            => $value,
        };
    }

    /**
     * Vérifie qu'une variable existe et n'est pas vide
     */
    public static function required(string $key): string
    {
        $value = self::get($key);

        if ($value === null || $value === '') {
            throw new RuntimeException(
                "Variable d'environnement requise non définie : $key"
            );
        }

        return $value;
    }
}
