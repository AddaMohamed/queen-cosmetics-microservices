<?php

namespace Tests\Feature;

use App\Evenements\Gestionnaires\CommandeAcceptee;
use App\Evenements\Gestionnaires\CommandeCreee;
use App\Evenements\Gestionnaires\CommandeLivree;
use App\Evenements\Gestionnaires\CommandeRefusee;
use App\Evenements\Gestionnaires\UtilisateurAnonymise;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Événements reçus (contracts/events.md) : commande.* (commandes) et utilisateur.anonymise (identite). */
class EvenementsCommandesTest extends TestCase
{
    use RefreshDatabase;

    private function evenement(string $type, array $data): array
    {
        return ['id' => (string) Str::uuid(), 'type' => $type, 'version' => 1, 'occurred_at' => now()->toIso8601String(), 'data' => $data];
    }

    private function creee(int $id = 10, array $plus = []): array
    {
        return $plus + [
            'commande_id' => $id, 'reference' => 'QC-'.$id, 'client_id' => 7, 'client_nom' => 'Salma', 'client_email' => 'salma@queen.test',
            'total' => 249.9, 'statut' => 'En attente', 'date_commande' => '2026-12-12T10:00:00+00:00',
        ];
    }

    private function traiter(string $classe, array $data): void
    {
        (new $classe)->traiter($data, $this->evenement('x', $data));
    }

    private function etat(int $commandeId = 10): array
    {
        $p = Payment::where('commande_id', $commandeId)->firstOrFail();

        return [$p->statut_commande, $p->statut];
    }

    public function test_abonnements_declares(): void
    {
        $this->assertSame([
            'commandes' => [
                'commande.creee' => CommandeCreee::class,
                'commande.acceptee' => CommandeAcceptee::class,
                'commande.refusee' => CommandeRefusee::class,
                'commande.livree' => CommandeLivree::class,
            ],
            'identite' => ['utilisateur.anonymise' => UtilisateurAnonymise::class],
        ], config('evenements.abonnements'));
        $this->assertSame('finances', config('evenements.service'));
    }

    public function test_commande_creee_ajoute_un_paiement_non_paye_une_seule_fois(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee());
        $this->traiter(CommandeCreee::class, $this->creee(10, ['total' => 1]));   // rejoué : rien ne change

        $p = Payment::sole();
        $this->assertSame([10, 7, 'Salma', 'salma@queen.test', 'En attente', 249.9, 'Livraison', 'Non paye'],
            [$p->commande_id, $p->client_id, $p->client_nom, $p->client_email, $p->statut_commande, $p->montant, $p->methode, $p->statut]);
        $this->assertSame('2026-12-12T10:00:00+00:00', $p->date_commande->toIso8601String());
        $this->assertNull($p->paye_le);
    }

    public function test_commande_livree_donne_paiement_paye(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee());
        $this->traiter(CommandeAcceptee::class, ['commande_id' => 10, 'reference' => 'QC-10']);
        $this->assertSame(['Acceptee', 'Non paye'], $this->etat());

        $this->traiter(CommandeLivree::class, ['commande_id' => 10, 'reference' => 'QC-10']);
        $this->traiter(CommandeLivree::class, ['commande_id' => 10, 'reference' => 'QC-10']);   // rejoué

        $this->assertSame(['Livree', 'Paye'], $this->etat());
        $this->assertNotNull(Payment::sole()->paye_le);
    }

    public function test_refus_depuis_en_attente_et_annulation_depuis_acceptee(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee(10));
        $this->traiter(CommandeCreee::class, $this->creee(11));
        $this->traiter(CommandeRefusee::class, ['commande_id' => 10, 'reference' => 'QC-10']);
        $this->traiter(CommandeAcceptee::class, ['commande_id' => 11, 'reference' => 'QC-11']);
        $this->traiter(CommandeRefusee::class, ['commande_id' => 11, 'reference' => 'QC-11']);

        $this->assertSame(['Refusee', 'Non paye'], $this->etat(10));
        $this->assertSame(['Refusee', 'Non paye'], $this->etat(11));
    }

    public function test_transition_impossible_ignoree(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee(10));
        $this->traiter(CommandeRefusee::class, ['commande_id' => 10, 'reference' => 'QC-10']);
        $this->traiter(CommandeAcceptee::class, ['commande_id' => 10, 'reference' => 'QC-10']);   // refusée : reste refusée
        $this->traiter(CommandeLivree::class, ['commande_id' => 10, 'reference' => 'QC-10']);
        $this->assertSame(['Refusee', 'Non paye'], $this->etat(10));
    }

    // Un événement arrivé avant celui qu'il attend doit échouer (donc être repris), jamais être perdu
    public function test_evenement_arrive_trop_tot_est_repris(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee(10));

        foreach ([999, 10] as $id) {   // commande inconnue, puis livrée avant acceptée
            $echec = false;   // pas de fail() dans le try : son exception est elle-même une RuntimeException
            try {
                $this->traiter(CommandeLivree::class, ['commande_id' => $id, 'reference' => 'QC-'.$id]);
            } catch (\RuntimeException) {
                $echec = true;
            }
            $this->assertTrue($echec, 'L’événement devait échouer pour être repris.');
        }
        $this->assertDatabaseCount('paiements', 1);
        $this->assertSame(['En attente', 'Non paye'], $this->etat(10));
    }

    public function test_statut_inconnu_a_la_creation_devient_en_attente(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee(10, ['statut' => 'Bizarre']));

        $this->assertSame(['En attente', 'Non paye'], $this->etat(10));
    }

    public function test_utilisateur_anonymise_remplace_nom_et_email_de_ce_client_seulement(): void
    {
        $this->traiter(CommandeCreee::class, $this->creee(10));
        $this->traiter(CommandeCreee::class, $this->creee(11));
        $this->traiter(CommandeCreee::class, $this->creee(12, ['client_id' => 8, 'client_nom' => 'Nadia', 'client_email' => 'nadia@queen.test']));
        $data = ['utilisateur_id' => 7, 'nom' => 'Utilisateur supprimé', 'email' => 'supprime-7@queen.invalid'];

        $this->traiter(UtilisateurAnonymise::class, $data);
        $this->traiter(UtilisateurAnonymise::class, $data);

        $this->assertSame(2, Payment::where('client_nom', 'Utilisateur supprimé')->where('client_email', 'supprime-7@queen.invalid')->count());
        $this->assertSame('Nadia', Payment::where('commande_id', 12)->value('client_nom'));
    }

    public function test_le_consommateur_traite_les_vrais_flux_commandes_et_identite(): void
    {
        // Flux isolés pour ce test (Redis est partagé) ; les abonnements sont ceux de config/evenements.php.
        $prefixe = 'test.'.Str::random(8).'.';
        config(['evenements.prefixe' => $prefixe]);
        $redis = Redis::connection()->client();
        $creee = $this->evenement('commande.creee', $this->creee(10));
        $flux = [
            $creee,
            $creee,   // même id : doublon ignoré
            $this->evenement('commande.acceptee', ['commande_id' => 10, 'reference' => 'QC-10']),
            $this->evenement('commande.livree', ['commande_id' => 10, 'reference' => 'QC-10']),
        ];

        try {
            foreach ($flux as $e) {
                $redis->xAdd($prefixe.'commandes', '*', ['event' => json_encode($e)]);
            }
            $redis->xAdd($prefixe.'identite', '*', ['event' => json_encode(
                $this->evenement('utilisateur.anonymise', ['utilisateur_id' => 7, 'nom' => 'Anonyme', 'email' => 'anonyme@queen.invalid'])
            )]);
            $this->artisan('evenements:consommer', ['--once' => true])->assertSuccessful();
        } finally {
            foreach ($redis->keys($prefixe.'*') as $cle) {
                $redis->del($cle);
            }
        }

        $p = Payment::sole();
        $this->assertSame(['Livree', 'Paye', 'Anonyme'], [$p->statut_commande, $p->statut, $p->client_nom]);
        $this->assertDatabaseCount('evenements_traites', 4);

        $this->commeAdmin()->getJson('/api/admin/finances')->assertOk()
            ->assertJsonPath('summary.encaisse', 249.9)
            ->assertJsonPath('payments.0.payment_status', 'Paye');
    }
}
