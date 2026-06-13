<?php

class Utilisateur {
    public function __construct(private string $nom, private string $email, private string $telephone) {}
    public function getEmail(): string { return $this->email; }
}

interface IPortefeuille {
    public function getSolde(): float;
    public function ajouter(float $montant): void;
}

interface IWeb3Compatible {
    public function transfererSurBlockchain(string $adresse, float $montant): void;
}

class PortefeuilleFiat implements IPortefeuille {
    private float $solde = 0;
    public function getSolde(): float { return $this->solde; }
    public function ajouter(float $montant): void { $this->solde += $montant; }
    
    public function retirerAuxDistributeurs(float $montant): void {
        if ($montant > $this->solde) throw new Exception("Solde insuffisant");
        $this->solde -= $montant;
    }
}

class PortefeuilleCrypto implements IPortefeuille, IWeb3Compatible {
    private float $solde = 0;
    public function getSolde(): float { return $this->solde; }
    public function ajouter(float $montant): void { $this->solde += $montant; }
    
    public function transfererSurBlockchain(string $adresse, float $montant): void {
        if ($montant > $this->solde) throw new Exception("Solde insuffisant");
        $this->solde -= $montant;
    }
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

    public function effectuerDepot(IPortefeuille $portefeuille, float $montant, Utilisateur $user, IMethodePaiement $methode) {
        $frais = $methode->calculerFrais($montant);
        $portefeuille->ajouter($montant - $frais);
        $this->repo->sauvegarder($user, $montant);
        $this->notifService->envoyerSms($user, "Dépôt validé");
    }
}

// --- Main ---
$user = new Utilisateur("Alice", "alice@email.com", "0600000000");
$walletFiat = new PortefeuilleFiat();
$walletCrypto = new PortefeuilleCrypto();
$repo = new HistoriqueRepository();
$notifService = new ServiceNotification();
$gestionnaire = new GestionnaireTransaction($notifService, $repo);

while (true) {
    echo "\n=== MENU WALLET (ISP) ===\n";
    echo "1. Déposer sur Wallet Fiat (Carte)\n";
    echo "2. Déposer sur Wallet Crypto (Crypto)\n";
    echo "3. Quitter\nChoix : ";
    $choix = trim(fgets(STDIN));
    
    if ($choix === '3') {
        echo "Au revoir !\n";
        break;
    }
    
    if ($choix === '1') {
        $gestionnaire->effectuerDepot($walletFiat, 100, $user, new PaiementCarte());
        $walletFiat->retirerAuxDistributeurs(50);
        echo "=> Opérations Fiat réussies. Solde: " . $walletFiat->getSolde() . " €\n";
    } elseif ($choix === '2') {
        $gestionnaire->effectuerDepot($walletCrypto, 100, $user, new PaiementCrypto());
        $walletCrypto->transfererSurBlockchain("0xABC123...", 30);
        echo "=> Opérations Crypto réussies. Solde: " . $walletCrypto->getSolde() . " BTC\n";
    }
}
