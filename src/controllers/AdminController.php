<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Scrutin;
use App\Models\Electeur;
use App\Models\Candidat;
use App\Models\Bulletin;
use App\Models\Administrateur;

class AdminController extends Controller
{
    private $scrutinModel;
    private $electeurModel;
    private $candidatModel;
    private $bulletinModel;
    private $adminModel;

    public function __construct()
    {
        parent::__construct();
        $this->scrutinModel = new Scrutin();
        $this->electeurModel = new Electeur();
        $this->candidatModel = new Candidat();
        $this->bulletinModel = new Bulletin();
        $this->adminModel = new Administrateur();
    }

    public function dashboard()
    {
        $stats = [
            'total_scrutins' => count($this->scrutinModel->all()),
            'scrutins_actifs' => count($this->scrutinModel->findActifs()),
            'total_electeurs' => count($this->electeurModel->all()),
            'electeurs_a_vote' => count($this->electeurModel->findAyantVote()),
            'taux_participation' => $this->calculerTauxParticipationGlobal()
        ];

        $derniersVotes = $this->bulletinModel->getDerniersAvecDetails(10);
        $scrutinsRecents = $this->scrutinModel->getRecents(5);

        $this->renderView('admin/dashboard.php', [
            'stats' => $stats,
            'derniersVotes' => $derniersVotes,
            'scrutinsRecents' => $scrutinsRecents
        ]);
    }

    public function listeScrutins()
    {
        $scrutins = $this->scrutinModel->getAllWithStats();
        $this->renderView('admin/scrutins/index.php', ['scrutins' => $scrutins]);
    }

    public function creerScrutinForm()
    {
        $this->renderView('admin/scrutins/create.php');
    }

    public function creerScrutin()
    {
        $data = [
            'titre' => $_POST['titre'],
            'description' => $_POST['description'],
            'date_debut' => $_POST['date_debut'],
            'date_fin' => $_POST['date_fin'],
            'est_actif' => isset($_POST['est_actif']) ? 1 : 0
        ];

        // Validation
        $errors = $this->validerScrutin($data);
        if (!empty($errors)) {
            $_SESSION['admin_flash_error'] = implode('<br>', $errors);
            $this->redirect('/admin/scrutin/creer');
            return;
        }

        $id = $this->scrutinModel->create($data);
        
        if ($id) {
            // Gérer l'upload des photos des candidats si nécessaire
            $this->gererCandidats($id, $_POST['candidats'] ?? []);
            
            $_SESSION['admin_flash_success'] = "Scrutin créé avec succès !";
            $this->redirect('/admin/scrutins');
        } else {
            $_SESSION['admin_flash_error'] = "Erreur lors de la création du scrutin.";
            $this->redirect('/admin/scrutin/creer');
        }
    }

    public function resultats($id)
    {
        $scrutin = $this->scrutinModel->find($id);
        if (!$scrutin) {
            $_SESSION['admin_flash_error'] = "Scrutin introuvable.";
            $this->redirect('/admin/scrutins');
            return;
        }

        $resultats = $this->bulletinModel->getResultatsParScrutin($id);
        $participants = $this->electeurModel->countAyantVoteParScrutin($id);
        $totalElecteurs = $this->electeurModel->countTotal();

        $this->renderView('admin/resultats.php', [
            'scrutin' => $scrutin,
            'resultats' => $resultats,
            'participants' => $participants,
            'totalElecteurs' => $totalElecteurs,
            'tauxParticipation' => $totalElecteurs > 0 ? round(($participants / $totalElecteurs) * 100, 2) : 0
        ]);
    }

    public function gestionAdministrateurs()
    {
        // Cette méthode est protégée par SuperAdminMiddleware
        $admins = $this->adminModel->getAllWithRoles();
        $this->renderView('admin/gestion_admins.php', ['admins' => $admins]);
    }

    public function creerAdministrateur()
    {
        // Vérification que c'est bien un super admin (déjà fait par le middleware)
        
        $data = [
            'email' => $_POST['email'],
            'nom' => $_POST['nom'],
            'prenom' => $_POST['prenom'],
            'mot_de_passe' => $_POST['mot_de_passe'],
            'role' => $_POST['role']
        ];

        // Validation
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['admin_flash_error'] = "Email invalide.";
            $this->redirect('/admin/administrateurs');
            return;
        }

        if (strlen($data['mot_de_passe']) < 8) {
            $_SESSION['admin_flash_error'] = "Le mot de passe doit faire au moins 8 caractères.";
            $this->redirect('/admin/administrateurs');
            return;
        }

        // Vérifier si l'email existe déjà
        if ($this->adminModel->findByEmail($data['email'])) {
            $_SESSION['admin_flash_error'] = "Cet email est déjà utilisé.";
            $this->redirect('/admin/administrateurs');
            return;
        }

        if ($this->adminModel->creer($data)) {
            $_SESSION['admin_flash_success'] = "Administrateur créé avec succès !";
        } else {
            $_SESSION['admin_flash_error'] = "Erreur lors de la création de l'administrateur.";
        }

        $this->redirect('/admin/administrateurs');
    }

    private function validerScrutin($data)
    {
        $errors = [];
        
        if (empty($data['titre'])) {
            $errors[] = "Le titre est requis.";
        }
        
        if (empty($data['date_debut'])) {
            $errors[] = "La date de début est requise.";
        }
        
        if (empty($data['date_fin'])) {
            $errors[] = "La date de fin est requise.";
        }
        
        if (!empty($data['date_debut']) && !empty($data['date_fin'])) {
            $debut = new \DateTime($data['date_debut']);
            $fin = new \DateTime($data['date_fin']);
            
            if ($debut >= $fin) {
                $errors[] = "La date de fin doit être postérieure à la date de début.";
            }
        }
        
        return $errors;
    }

    private function gererCandidats($scrutinId, $candidats)
    {
        // Logique pour ajouter les candidats au scrutin
        foreach ($candidats as $ordre => $candidat) {
            if (!empty($candidat['nom'])) {
                $this->candidatModel->create([
                    'scrutin_id' => $scrutinId,
                    'nom' => $candidat['nom'],
                    'programme' => $candidat['programme'] ?? '',
                    'photo_url' => $this->uploadPhoto($candidat['photo'] ?? null),
                    'ordre' => $ordre
                ]);
            }
        }
    }

    private function uploadPhoto($file)
    {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $extension;
        $destination = __DIR__ . '/../../public/uploads/candidats/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return '/uploads/candidats/' . $filename;
        }
        
        return null;
    }

    private function calculerTauxParticipationGlobal()
    {
        $total = count($this->electeurModel->all());
        if ($total === 0) return 0;
        
        $ontVote = count($this->electeurModel->findAyantVote());
        return round(($ontVote / $total) * 100, 2);
    }
}