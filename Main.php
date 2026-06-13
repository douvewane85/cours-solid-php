<?php

class Utilisateur {
    public function __construct(private string $nom, private string $email, private string $telephone) {}
    public function getEmail(): string { return $this->email; }
}

class Portefeuille {
    private float $solde = 0;
    
    public function getSolde(): float { return $this->solde; }
    
    public function ajouter(float $montant): void { $this->solde += $montant; }
    
    public function retirer(float $montant): void {
        if ($montant > $this->solde) throw new Exception("Solde insuffisant");
        $this->solde -= $montant;
    }
}

class HistoriqueRepository {
    private array $transactions = [];
    public function sauvegarder(Utilisateur $user, float $montant): void {
        $this->transactions[] = "Action par {$user->getEmail()} d'un montant de {$montant}";
    }
}

class ServiceNotification {
    public function envoyerSms(Utilisateur $user, string $msg): void { /* Envoi SMS */ }
}

class GestionnaireTransaction {
    public function __construct(
        private ServiceNotification $notifService,
        private HistoriqueRepository $repo
    ) {}

    public function effectuerDepot(Portefeuille $portefeuille, float $montant, Utilisateur $user, string $methode) {
        $frais = $this->calculerFrais($montant, $methode);
        $portefeuille->ajouter($montant - $frais);
        $this->repo->sauvegarder($user, $montant);
        $this->notifService->envoyerSms($user, "Dépôt validé");
    }
    
    private function calculerFrais(float $montant, string $methode): float {
        // La gestion des frais est "en dur" (Violation OCP)
        if ($methode === 'CARTE') return $montant * 0.015;
        if ($methode === 'CRYPTO') return $montant * 0.02;
        return 0; 
    }
}

// --- Main ---
$user = new Utilisateur("Alice", "alice@email.com", "0600000000");
$portefeuille = new Portefeuille();
$repo = new HistoriqueRepository();
$notifService = new ServiceNotification();
$gestionnaire = new GestionnaireTransaction($notifService, $repo);

while (true) {
    echo "\n=== MENU WALLET (SRP) ===\n";
    echo "Solde du Portefeuille: " . $portefeuille->getSolde() . " €\n";
    echo "1. Déposer\n2. Quitter\nChoix : ";
    $choix = trim(fgets(STDIN));
    
    if ($choix === '2') {
        echo "Au revoir !\n";
        break;
    }
    
    if ($choix === '1') {
        echo "Montant du dépôt : ";
        $montant = (float)trim(fgets(STDIN));
        $gestionnaire->effectuerDepot($portefeuille, $montant, $user, "CARTE");
        echo "=> Dépôt réussi !\n";
    }
}
