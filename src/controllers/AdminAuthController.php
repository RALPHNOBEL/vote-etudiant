<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Administrateur;

class AdminAuthController extends Controller
{
    public function loginForm()
    {
        require_once __DIR__ . '/../../views/admin/login.php';
    }

    public function login()
    {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $motDePasse = $_POST['mot_de_passe'] ?? '';

        if (!$email || empty($motDePasse)) {
            $_SESSION['admin_flash_error'] = "Email ou mot de passe invalide.";
            $this->redirect('/admin/login');
            return;
        }

        $adminModel = new Administrateur();
        $admin = $adminModel->connecter($email, $motDePasse);

        if (!$admin) {
            $_SESSION['admin_flash_error'] = "Identifiants incorrects.";
            $this->redirect('/admin/login');
            return;
        }

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_nom'] = $admin['prenom'] . ' ' . $admin['nom'];
        $_SESSION['admin_role'] = $admin['role'];

        $this->redirect('/admin/dashboard');
    }

    public function logout()
    {
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_nom']);
        unset($_SESSION['admin_role']);
        $this->redirect('/admin/login');
    }
}