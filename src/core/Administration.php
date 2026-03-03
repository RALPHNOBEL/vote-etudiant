<?php
namespace App\Models;

use App\Core\Model;

class Administrateur extends Model
{
    protected $table = 'administrateurs';

    public function findByEmail($email)
    {
        return $this->findOneBy(['email' => $email]);
    }

    public function connecter($email, $motDePasse)
    {
        $admin = $this->findByEmail($email);
        if ($admin && password_verify($motDePasse, $admin['mot_de_passe_hash'])) {
            // Mettre à jour le dernier accès
            $stmt = $this->db->prepare("UPDATE administrateurs SET dernier_acces = NOW() WHERE id = ?");
            $stmt->execute([$admin['id']]);
            return $admin;
        }
        return false;
    }

    public function creer($data)
    {
        $data['mot_de_passe_hash'] = password_hash($data['mot_de_passe'], PASSWORD_DEFAULT);
        unset($data['mot_de_passe']);
        return $this->create($data);
    }

    public function getAllWithRoles()
    {
        $stmt = $this->db->query("SELECT id, email, nom, prenom, role, dernier_acces, created_at FROM administrateurs ORDER BY id DESC");
        return $stmt->fetchAll();
    }
}