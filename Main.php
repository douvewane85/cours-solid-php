<?php

class Utilisateur {
    private float $solde = 0;
    public function __construct(private string $nom, private string $email, private string $telephone) {}
    public function getSolde(): float { return $this->solde; }
    public function setSolde(float $solde): void { $this->solde = $solde; }
    public function getEmail(): string { return $this->email; }
}

class GestionWallet {
    private array $transactions = []; // Stockage des données en mémoire

    public function effectuerDepot(Utilisateur $user, float $montant, string $methode) {
        $frais = $this->calculerFrais($montant, $methode);
        $this->ajouterFonds($user, $montant - $frais);
        $this->sauvegarderEnBaseDeDonnees($user, "Dépôt", $montant);
        $this->envoyerSmsConfirmation($user, "Dépôt de " . $montant . " validé.");
    }

    public function effectuerRetrait(Utilisateur $user, float $montant) {
        $this->retirerFonds($user, $montant);
        $this->sauvegarderEnBaseDeDonnees($user, "Retrait", $montant);
        $this->envoyerSmsConfirmation($user, "Retrait de " . $montant . " validé.");
    }

    private function calculerFrais(float $montant, string $methode): float {
        // Violation OCP : Si on ajoute "PAYPAL", il faut modifier ici
        if ($methode === 'CARTE') return $montant * 0.015;
        if ($methode === 'CRYPTO') return $montant * 0.02;
        return 0; // Virement
    }

    private function ajouterFonds(Utilisateur $user, float $montant) {
        // Violation SRP : La classe gère l'état du solde utilisateur
        $user->setSolde($user->getSolde() + $montant);
    }

    private function retirerFonds(Utilisateur $user, float $montant) {
        if ($montant > $user->getSolde()) throw new Exception("Solde insuffisant");
        $user->setSolde($user->getSolde() - $montant);
    }

    private function sauvegarderEnBaseDeDonnees(Utilisateur $user, string $type, float $montant) {
        // Violation SRP et DIP : La classe gère elle-même son stockage
        $this->transactions[] = "User: {$user->getEmail()} | Type: {$type} | Montant: {$montant}";
    }

    private function envoyerSmsConfirmation(Utilisateur $user, string $message) {
        // Violation SRP et DIP : Couplage fort avec un fournisseur SMS
        // echo "Envoi SMS via Twilio API ...";
    }
}

// --- Main ---
$user = new Utilisateur("Alice", "alice@email.com", "0600000000");
$gestionWallet = new GestionWallet();

while (true) {
    echo "\n=== MENU WALLET (MONOLITHE) ===\n";
    echo "Solde: " . $user->getSolde() . " €\n";
    echo "1. Déposer\n2. Retirer\n3. Quitter\nChoix : ";
    $choix = trim(fgets(STDIN));
    
    if ($choix === '3') {
        echo "Au revoir !\n";
        break;
    }
    
    if ($choix === '1') {
        echo "Montant du dépôt : ";
        $montant = (float)trim(fgets(STDIN));
        $gestionWallet->effectuerDepot($user, $montant, "CARTE");
        echo "=> Dépôt réussi !\n";
    } elseif ($choix === '2') {
        echo "Montant du retrait : ";
        $montant = (float)trim(fgets(STDIN));
        try {
            $gestionWallet->effectuerRetrait($user, $montant);
            echo "=> Retrait réussi !\n";
        } catch (Exception $e) {
            echo "=> Erreur : " . $e->getMessage() . "\n";
        }
    }
}
