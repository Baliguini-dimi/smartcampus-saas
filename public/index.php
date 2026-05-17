<?php
/**
 * SmartCampus SaaS — Point d'entrée unique
 * Tout passe par ici. Seul dossier public/ est exposé sur le web.
 */

// Bootstrap
require dirname(__DIR__) . '/core/bootstrap.php';

// Router
require dirname(__DIR__) . '/core/Router.php';

// Routes
$router = new Router();
require dirname(__DIR__) . '/routes/web.php';

// Dispatcher
$router->dispatch();
