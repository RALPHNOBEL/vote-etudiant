<?php
/* Routes d'authentification admin
$router->addRoute('GET', '/admin/login', 'AdminAuthController@loginForm');
$router->addRoute('POST', '/admin/login', 'AdminAuthController@login');
$router->addRoute('GET', '/admin/logout', 'AdminAuthController@logout');

// Routes admin protégées (vérification dans chaque méthode du contrôleur)
$router->addRoute('GET', '/admin/tableau-de-bord', 'AdminController@tableauDeBord');
$router->addRoute('GET', '/admin/scrutins', 'AdminController@listeScrutins');
$router->addRoute('GET', '/admin/scrutin/creer', 'AdminController@creerScrutinForm');
$router->addRoute('POST', '/admin/scrutin/creer', 'AdminController@creerScrutin');
/** */

require __DIR__ . '/../vendor/autoload.php';

use App\Core\Router;
use Dotenv\Dotenv;

// Chargement des variables d'environnement
$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Configuration du mode debug
if ($_ENV['APP_DEBUG'] === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    
    // Whoops pour les erreurs plus jolies en dev
    $whoops = new \Whoops\Run;
    $whoops->pushHandler(new \Whoops\Handler\PrettyPageHandler);
    $whoops->register();
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Démarrage de la session
session_start();

// Initialisation du routeur
$router = new Router();

// Routes publiques
$router->get('/', 'AuthController@demandeCode');
$router->post('/envoyer-code', 'AuthController@envoyerCode');
$router->get('/saisie-code', 'AuthController@saisieCode');
$router->post('/verifier-code', 'AuthController@verifierCode');
$router->get('/vote', 'VoteController@bulletin', ['App\Core\Middleware\AuthMiddleware']);
$router->post('/vote', 'VoteController@enregistrerVote', ['App\Core\Middleware\AuthMiddleware']);
$router->get('/confirmation', 'VoteController@confirmation');

// Routes admin
$router->get('/admin/login', 'AdminAuthController@loginForm');
$router->post('/admin/login', 'AdminAuthController@login');
$router->get('/admin/logout', 'AdminAuthController@logout');

// Routes admin protégées
$router->get('/admin', 'AdminController@dashboard', ['App\Core\Middleware\AdminMiddleware']);
$router->get('/admin/dashboard', 'AdminController@dashboard', ['App\Core\Middleware\AdminMiddleware']);
$router->get('/admin/scrutins', 'AdminController@listeScrutins', ['App\Core\Middleware\AdminMiddleware']);
$router->get('/admin/scrutin/creer', 'AdminController@creerScrutinForm', ['App\Core\Middleware\AdminMiddleware']);
$router->post('/admin/scrutin/creer', 'AdminController@creerScrutin', ['App\Core\Middleware\AdminMiddleware']);
$router->get('/admin/scrutin/modifier/{id}', 'AdminController@modifierScrutinForm', ['App\Core\Middleware\AdminMiddleware']);
$router->post('/admin/scrutin/modifier/{id}', 'AdminController@modifierScrutin', ['App\Core\Middleware\AdminMiddleware']);
$router->post('/admin/scrutin/supprimer/{id}', 'AdminController@supprimerScrutin', ['App\Core\Middleware\AdminMiddleware']);

$router->get('/admin/electeurs', 'AdminController@listeElecteurs', ['App\Core\Middleware\AdminMiddleware']);
$router->get('/admin/electeurs/importer', 'AdminController@importerElecteursForm', ['App\Core\Middleware\AdminMiddleware']);
$router->post('/admin/electeurs/importer', 'AdminController@importerElecteurs', ['App\Core\Middleware\AdminMiddleware']);
$router->post('/admin/electeurs/supprimer/{id}', 'AdminController@supprimerElecteur', ['App\Core\Middleware\AdminMiddleware']);

$router->get('/admin/resultats/{id}', 'AdminController@resultats', ['App\Core\Middleware\AdminMiddleware']);

// Routes réservées aux super-admins
$router->get('/admin/administrateurs', 'AdminController@gestionAdministrateurs', ['App\Core\Middleware\SuperAdminMiddleware']);
$router->post('/admin/administrateurs/creer', 'AdminController@creerAdministrateur', ['App\Core\Middleware\SuperAdminMiddleware']);

// Dispatch de la requête
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);