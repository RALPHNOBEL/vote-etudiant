<?php
namespace App\Models;

use App\Core\Model;

class Administrateur extends Model
{
    protected $table = 'administrateurs';

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM administrateurs WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function connecter($email, $motDePasse)
    {
        $admin = $this->findByEmail($email);
        if ($admin && password_verify($motDePasse, $admin['mot_de_passe_hash'])) {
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
}