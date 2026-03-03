<?php
require_once 'core/Model.php';

class Electeur extends Model {
    protected $table = 'electeurs';

    public function findByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM electeurs WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function marqueCommeVote($id) {
        $stmt = $this->pdo->prepare("UPDATE electeurs SET a_vote = TRUE WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>