<?php

class Utilisateur {
    public function __construct(private string $nom, private string $email, private string $telephone) {}
    public function getEmail(): string { return $this->email; }
}

interface IMethodePaiement {
    public function calculerFrais(float $montant): float;
}

class PaiementCarte implements IMethodePaiement {
    public function calculerFrais(float $montant): float { return $montant * 0.015; }
}

class PaiementVirement implements IMethodePaiement {
    public function calculerFrais(float $montant): float { return 0; }
}

class PaiementCrypto implements IMethodePaiement {
    public function calculerFrais(float $montant): float { return $montant * 0.02; }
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

    public function effectuerDepot(Portefeuille $portefeuille, float $montant, Utilisateur $user, IMethodePaiement $methode) {
        $frais = $methode->calculerFrais($montant); // Polymorphisme (Respect OCP)
        $portefeuille->ajouter($montant - $frais);
        $this->repo->sauvegarder($user, $montant);
        $this->notifService->envoyerSms($user, "Dépôt validé");
    }
}

// --- Main ---
$user = new Utilisateur("Alice", "alice@email.com", "0600000000");
$portefeuille = new Portefeuille();
$repo = new HistoriqueRepository();
$notifService = new ServiceNotification();
$gestionnaire = new GestionnaireTransaction($notifService, $repo);

while (true) {
    echo "\n=== MENU WALLET (OCP) ===\n";
    echo "Solde: " . $portefeuille->getSolde() . " €\n";
    echo "1. Dépôt par Carte (1.5% frais)\n2. Dépôt par Virement (0% frais)\n3. Quitter\nChoix : ";
    $choix = trim(fgets(STDIN));
    
    if ($choix === '3') {
        echo "Au revoir !\n";
        break;
    }
    
    echo "Montant : ";
    $montant = (float)trim(fgets(STDIN));
    $methode = ($choix === '1') ? new PaiementCarte() : new PaiementVirement();
    
    $gestionnaire->effectuerDepot($portefeuille, $montant, $user, $methode);
    echo "=> Dépôt réussi !\n";
}
