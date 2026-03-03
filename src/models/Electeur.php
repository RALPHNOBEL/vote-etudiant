<?php
namespace App\Models;

use App\Core\Model;

class Electeur extends Model
{
    protected $table = 'electeurs';

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM electeurs WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function marqueCommeVote($id)
    {
        $stmt = $this->db->prepare("UPDATE electeurs SET a_vote = TRUE WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // Ajoutez ici d'autres méthodes spécifiques aux électeurs si nécessaire
    // (ex: findByScrutin, findAyantVote, etc.)
}
?>