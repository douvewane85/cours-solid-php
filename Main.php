<?php

// 1. Entités de base
class Utilisateur {
    public function __construct(
        private string $nom,
        private string $email,
        private string $telephone
    ) {}
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
}

// 2. ISP : Ségrégation des interfaces du Portefeuille
interface IPortefeuille {
    public function getSolde(): float;
    public function ajouter(float $montant): void;
}

interface IWeb3Compatible {
    public function transfererSurBlockchain(string $adresse, float $montant): void;
}

// 3. LSP : Implémentations spécifiques sans forcer des méthodes inutiles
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

// 4. OCP : Stratégies de calcul des frais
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

// 5. DIP : Abstraction des notifications (DIP)
interface INotifier {
    public function envoyer(Utilisateur $user, string $message): void;
}

class EmailNotifier implements INotifier {
    public function envoyer(Utilisateur $user, string $message): void {
        // Envoi réel d'email
        // echo "Email envoyé à " . $user->getEmail() . "\n";
    }
}

class SmsNotifier implements INotifier {
    public function envoyer(Utilisateur $user, string $message): void {
        // Envoi réel de SMS via une API externe
        // echo "SMS envoyé au " . $user->getTelephone() . "\n";
    }
}

// 6. SRP : Le service de notification utilise DIP
class ServiceNotification {
    public function __construct(private INotifier $notifier) {}
    public function notifierUtilisateur(Utilisateur $user, string $msg): void {
        $this->notifier->envoyer($user, $msg);
    }
}

class HistoriqueRepository {
    private array $transactions = [];
    public function sauvegarder(Utilisateur $user, float $montant): void {
        $this->transactions[] = "Action par {$user->getEmail()} d'un montant de {$montant}";
    }
}

// 7. Chef d'orchestre : Le GestionnaireTransaction (SRP)
class GestionnaireTransaction {
    public function __construct(
        private ServiceNotification $notifService,
        private HistoriqueRepository $repo
    ) {}

    // Injection des dépendances IPortefeuille et IMethodePaiement via les paramètres
    public function effectuerDepot(IPortefeuille $portefeuille, float $montant, Utilisateur $user, IMethodePaiement $methode) {
        $frais = $methode->calculerFrais($montant);
        $portefeuille->ajouter($montant - $frais);
        $this->repo->sauvegarder($user, $montant);
        $this->notifService->notifierUtilisateur($user, "Dépôt validé !");
    }
}

// --- Main ---
$user = new Utilisateur("Alice", "alice@email.com", "0600000000");
$walletFiat = new PortefeuilleFiat();
$walletCrypto = new PortefeuilleCrypto();
$repo = new HistoriqueRepository();

// Choix de la stratégie de notification (DIP)
$emailNotifier = new EmailNotifier();
$notifService = new ServiceNotification($emailNotifier);
$gestionnaire = new GestionnaireTransaction($notifService, $repo);

while (true) {
    echo "\n=== MENU WALLET (DIP - ARCHITECTURE FINALE) ===\n";
    echo "1. Dépôt Virement sur Wallet Fiat (0% frais)\n";
    echo "2. Dépôt Crypto sur Wallet Crypto (2% frais)\n";
    echo "3. Quitter\nChoix : ";
    $choix = trim(fgets(STDIN));
    
    if ($choix === '3') {
        echo "Au revoir !\n";
        break;
    }
    
    echo "Montant : ";
    $montant = (float)trim(fgets(STDIN));
    
    if ($choix === '1') {
        $gestionnaire->effectuerDepot($walletFiat, $montant, $user, new PaiementVirement());
        echo "=> Opération Fiat réussie. Solde: " . $walletFiat->getSolde() . " €\n";
    } elseif ($choix === '2') {
        $gestionnaire->effectuerDepot($walletCrypto, $montant, $user, new PaiementCrypto());
        echo "=> Opération Crypto réussie. Solde: " . $walletCrypto->getSolde() . " BTC\n";
    }
}
