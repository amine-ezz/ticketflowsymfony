<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Commentaire;
use App\Entity\Priorite;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : comptes, catégories, priorités, tickets et commentaires.
 * Chargement : php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    /** Mot de passe commun à tous les comptes de démonstration (documenté dans le README). */
    public const DEMO_PASSWORD = 'Password123!';

    private const TICKET_COUNT = 50;

    /** [titre, description, nom de la catégorie] */
    private const TICKET_TEMPLATES = [
        ['Impossible de se connecter au Wi-Fi du campus', 'Depuis ce matin mon ordinateur ne parvient plus à se connecter au réseau Wi-Fi. Le message indique « Authentification échouée » alors que mon mot de passe est correct.', 'Réseau'],
        ['Imprimante du couloir hors service', 'L’imprimante du deuxième étage affiche une erreur de bourrage papier alors qu’il n’y a aucun papier coincé. Plusieurs collègues sont concernés.', 'Matériel'],
        ['Écran qui clignote par intermittence', 'Mon écran clignote plusieurs fois par heure, surtout quand je lance une visioconférence. J’ai déjà changé le câble sans effet.', 'Matériel'],
        ['Demande d’installation de Visual Studio Code', 'J’ai besoin de Visual Studio Code et de Git sur mon poste pour mes travaux pratiques de développement web.', 'Logiciel'],
        ['Mot de passe oublié sur la plateforme pédagogique', 'Je n’arrive plus à accéder à la plateforme de cours et la procédure de réinitialisation ne m’envoie aucun e-mail.', 'Accès & comptes'],
        ['Boîte mail pleine, impossible de recevoir', 'Je reçois un message indiquant que ma boîte est saturée. Pouvez-vous augmenter mon quota ou m’aider à la nettoyer ?', 'Messagerie'],
        ['Lenteur extrême du poste de travail', 'Mon ordinateur met plus de dix minutes à démarrer et les applications se figent régulièrement depuis la dernière mise à jour.', 'Matériel'],
        ['Erreur au lancement de Microsoft Office', 'Word et Excel affichent « Le produit n’a pas pu être activé » à chaque ouverture, ce qui m’empêche de modifier mes documents.', 'Logiciel'],
        ['Accès refusé au dossier partagé du service', 'Je n’ai plus accès au dossier partagé de mon équipe depuis hier. Mon collègue y accède normalement avec le même profil.', 'Accès & comptes'],
        ['VPN qui se déconnecte toutes les dix minutes', 'En télétravail, la connexion VPN se coupe régulièrement et je dois me reconnecter manuellement, ce qui interrompt mes transferts de fichiers.', 'Réseau'],
        ['Demande de création d’un compte stagiaire', 'Un stagiaire arrive lundi dans notre service. Merci de créer son compte et de lui donner accès aux outils de base.', 'Accès & comptes'],
        ['Clavier avec plusieurs touches défectueuses', 'Les touches E et espace ne répondent qu’une fois sur deux. Je souhaiterais un clavier de remplacement.', 'Matériel'],
        ['Les e-mails partent dans les courriers indésirables', 'Les messages que j’envoie à nos partenaires finissent dans leurs spams. Plusieurs d’entre eux me l’ont signalé cette semaine.', 'Messagerie'],
        ['Mise à jour Windows bloquée à 30 %', 'La mise à jour est restée à 30 % pendant toute la nuit. J’ai peur d’éteindre l’ordinateur de force.', 'Logiciel'],
        ['Projecteur de la salle B12 sans image', 'Le projecteur s’allume mais n’affiche aucune image, quel que soit l’ordinateur branché. J’ai un cours demain à huit heures.', 'Matériel'],
        ['Connexion Ethernet instable au laboratoire', 'Les postes du laboratoire perdent la connexion filaire plusieurs fois par jour, ce qui coupe les sessions de travail des étudiants.', 'Réseau'],
        ['Licence logicielle expirée', 'Le logiciel de modélisation que j’utilise indique que sa licence a expiré. Merci de la renouveler avant la fin de la semaine.', 'Logiciel'],
        ['Calendrier partagé non synchronisé avec mon téléphone', 'Les réunions ajoutées sur l’ordinateur n’apparaissent plus sur mon téléphone depuis le changement de mot de passe.', 'Messagerie'],
        ['Demande d’espace de stockage supplémentaire', 'Mon dossier personnel est plein à 98 %. Pourriez-vous augmenter mon espace pour le projet de fin d’année ?', 'Accès & comptes'],
        ['Ventilateur de l’ordinateur portable très bruyant', 'Le ventilateur tourne à pleine vitesse en permanence et la machine chauffe, même quand je ne lance aucun programme.', 'Matériel'],
        ['Site de l’intranet inaccessible', 'Depuis ce matin, la page de l’intranet affiche une erreur de connexion expirée. Le reste d’internet fonctionne normalement.', 'Réseau'],
        ['Besoin d’un adaptateur HDMI pour une présentation', 'Je dois présenter mon projet jeudi et mon ordinateur n’a pas de sortie HDMI. Est-il possible d’emprunter un adaptateur ?', 'Autre'],
        ['L’antivirus signale un fichier suspect', 'L’antivirus a placé en quarantaine un fichier téléchargé depuis le site d’un fournisseur. Puis-je l’ouvrir sans risque ?', 'Logiciel'],
        ['Question sur la sauvegarde des données', 'Quelle est la procédure pour sauvegarder les fichiers de mon poste avant le changement de matériel prévu le mois prochain ?', 'Autre'],
    ];

    private const CATEGORIES = [
        'Matériel' => 'Ordinateurs, écrans, imprimantes, projecteurs et périphériques.',
        'Logiciel' => 'Installation, licences, mises à jour et erreurs applicatives.',
        'Réseau' => 'Wi-Fi, connexion filaire, VPN et accès aux services internes.',
        'Accès & comptes' => 'Création de comptes, mots de passe et droits d’accès.',
        'Messagerie' => 'Boîtes mail, calendriers et synchronisation.',
        'Autre' => 'Toute demande qui ne rentre pas dans les catégories précédentes.',
    ];

    private const USER_COMMENTS = [
        'Merci de vous en occuper rapidement, cela me bloque dans mon travail.',
        'Le problème est toujours présent ce matin.',
        'J’ai essayé de redémarrer, sans effet.',
        'Je peux vous recevoir à mon bureau cet après-midi si besoin.',
        'Voici plus de détails : le souci apparaît surtout en fin de journée.',
    ];

    private const AGENT_COMMENTS = [
        'Bonjour, j’ai bien pris en charge votre demande. Je reviens vers vous rapidement.',
        'Pouvez-vous préciser depuis quand le problème est apparu ?',
        'J’ai effectué un premier diagnostic, je poursuis les vérifications.',
        'Une intervention à distance est prévue dans la journée.',
        'Une pièce a été commandée, livraison attendue sous 48 heures.',
    ];

    private const AGENT_RESOLUTIONS = [
        'Le problème est corrigé. N’hésitez pas à rouvrir le ticket si cela se reproduit.',
        'Intervention terminée : tout fonctionne normalement désormais.',
        'Configuration rétablie, merci de confirmer que tout est en ordre de votre côté.',
    ];

    private Generator $faker;
    private ?string $passwordHash = null;

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
        $this->faker = Factory::create('fr_FR');
        // Même graine = mêmes données à chaque chargement (reproductible).
        $this->faker->seed(2026);
    }

    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        $categories = $this->createCategories($manager);
        $priorites = $this->createPriorites($manager);
        [$agents, $users] = $this->createUsers($manager);
        $this->createTickets($manager, $now, $categories, $priorites, $agents, $users);

        $manager->flush();
    }

    /** @return array<string, Categorie> indexées par nom */
    private function createCategories(ObjectManager $manager): array
    {
        $categories = [];
        foreach (self::CATEGORIES as $nom => $description) {
            $categorie = (new Categorie())->setNom($nom)->setDescription($description);
            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        return $categories;
    }

    /** @return array<int, Priorite> indexées par niveau (1 à 4) */
    private function createPriorites(ObjectManager $manager): array
    {
        $definitions = [
            ['Faible', 1, '#6C757D', 72],
            ['Normale', 2, '#0D6EFD', 48],
            ['Haute', 3, '#FD7E14', 24],
            ['Urgente', 4, '#DC3545', 4],
        ];

        $priorites = [];
        foreach ($definitions as [$libelle, $niveau, $couleur, $delaiHeures]) {
            $priorite = (new Priorite())
                ->setLibelle($libelle)
                ->setNiveau($niveau)
                ->setCouleur($couleur)
                ->setDelaiHeures($delaiHeures);
            $manager->persist($priorite);
            $priorites[$niveau] = $priorite;
        }

        return $priorites;
    }

    /** @return array{0: list<User>, 1: list<User>} [agents, utilisateurs] */
    private function createUsers(ObjectManager $manager): array
    {
        $this->makeUser($manager, 'admin@app.com', 'Sara', 'Alaoui', ['ROLE_ADMIN']);

        $agents = [
            $this->makeUser($manager, 'agent@app.com', 'Youssef', 'Bennani', ['ROLE_AGENT']),
            $this->makeUser($manager, 'agent2@app.com', 'Imane', 'Cherkaoui', ['ROLE_AGENT']),
            $this->makeUser($manager, 'agent3@app.com', 'Omar', 'Fassi', ['ROLE_AGENT']),
        ];

        $users = [$this->makeUser($manager, 'user@app.com', 'Karim', 'Tazi', ['ROLE_USER'])];
        for ($i = 2; $i <= 6; ++$i) {
            $users[] = $this->makeUser(
                $manager,
                sprintf('user%d@app.com', $i),
                $this->faker->firstName(),
                $this->faker->lastName(),
                ['ROLE_USER'],
            );
        }

        // Compte désactivé : sert à tester qu'un compte inactif ne peut pas se connecter.
        $this->makeUser($manager, 'inactif@app.com', 'Nadia', 'Berrada', ['ROLE_USER'], false);

        return [$agents, $users];
    }

    /** @param list<string> $roles */
    private function makeUser(ObjectManager $manager, string $email, string $prenom, string $nom, array $roles, bool $actif = true): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setPrenom($prenom)
            ->setNom($nom)
            ->setRoles($roles)
            ->setActif($actif);

        // Le hachage est lent à dessein : on le calcule une seule fois pour tous les comptes de démo.
        $this->passwordHash ??= $this->hasher->hashPassword($user, self::DEMO_PASSWORD);
        $user->setPassword($this->passwordHash);

        $manager->persist($user);

        return $user;
    }

    /**
     * @param array<string, Categorie> $categories
     * @param array<int, Priorite>     $priorites
     * @param list<User>               $agents
     * @param list<User>               $users
     */
    private function createTickets(ObjectManager $manager, \DateTimeImmutable $now, array $categories, array $priorites, array $agents, array $users): void
    {
        // On répète le catalogue de modèles (mélangé) jusqu'à avoir assez de tickets.
        $pool = [];
        while (count($pool) < self::TICKET_COUNT) {
            $pool = array_merge($pool, $this->faker->shuffle(self::TICKET_TEMPLATES));
        }

        for ($i = 0; $i < self::TICKET_COUNT; ++$i) {
            [$titre, $description, $nomCategorie] = $pool[$i];

            // Les 3 premiers tickets sont urgents et non fermés : ils alimentent le KPI « urgents ».
            if ($i < 3) {
                $priorite = $priorites[4];
                $statut = 0 === $i ? TicketStatus::Ouvert : TicketStatus::EnCours;
            } else {
                $priorite = $this->pickPriorite($priorites);
                $statut = $this->pickStatus();
            }

            $author = $this->faker->boolean(35) ? $users[0] : $this->faker->randomElement($users);

            // Un ticket « Ouvert » est souvent pas encore assigné ; les autres statuts ont toujours un agent.
            $agent = (TicketStatus::Ouvert === $statut && $this->faker->boolean(70))
                ? null
                : $this->pickAgent($agents);

            // 75 % des tickets datent des 30 derniers jours, les autres des 30 jours précédents.
            $maxHours = $this->faker->boolean(75) ? 30 * 24 : 60 * 24;
            $createdAt = $now->modify(sprintf('-%d hours', $this->faker->numberBetween(3, $maxHours)));

            // closedAt n'existe que pour Résolu et Fermé, après createdAt et avant maintenant.
            $closedAt = null;
            if (!$statut->isOpen()) {
                $candidate = $createdAt->modify(sprintf('+%d hours', $this->faker->numberBetween(3, 96)));
                $closedAt = min($candidate, $now->modify('-30 minutes'));
            }

            $ticket = (new Ticket())
                ->setTitre($titre)
                ->setDescription($description)
                ->setStatut($statut)
                ->setAuthor($author)
                ->setAssignedAgent($agent)
                ->setCategorie($categories[$nomCategorie])
                ->setPriorite($priorite)
                ->setCreatedAt($createdAt)
                ->setClosedAt($closedAt);

            $lastActivity = $this->addComments($manager, $ticket, $author, $agent, $createdAt, $closedAt, $now);

            $ticket->setUpdatedAt($closedAt ?? $lastActivity);
            $manager->persist($ticket);
        }
    }

    /** Crée le fil de discussion du ticket et renvoie la date de la dernière activité. */
    private function addComments(ObjectManager $manager, Ticket $ticket, User $author, ?User $agent, \DateTimeImmutable $createdAt, ?\DateTimeImmutable $closedAt, \DateTimeImmutable $now): \DateTimeImmutable
    {
        /** @var list<array{0: User, 1: string}> $thread */
        $thread = [];

        if (null !== $agent) {
            $thread[] = [$agent, $this->faker->randomElement(self::AGENT_COMMENTS)];
            if ($this->faker->boolean(70)) {
                $thread[] = [$author, $this->faker->randomElement(self::USER_COMMENTS)];
            }
            if ($this->faker->boolean(50)) {
                $thread[] = [$agent, $this->faker->randomElement(self::AGENT_COMMENTS)];
            }
        } elseif ($this->faker->boolean(50)) {
            $thread[] = [$author, $this->faker->randomElement(self::USER_COMMENTS)];
        }

        // Un ticket résolu ou fermé se termine par le message de résolution de l'agent.
        if (null !== $closedAt && null !== $agent) {
            $thread[] = [$agent, $this->faker->randomElement(self::AGENT_RESOLUTIONS)];
        }

        // Les commentaires sont répartis à intervalles réguliers entre la création et la fin du ticket.
        $startTs = $createdAt->getTimestamp();
        $endTs = ($closedAt ?? $now)->getTimestamp();
        $count = count($thread);
        $last = $createdAt;

        foreach ($thread as $index => [$auteur, $contenu]) {
            $timestamp = $startTs + intdiv(($endTs - $startTs) * ($index + 1), $count + 1);
            $last = $createdAt->setTimestamp($timestamp);

            $commentaire = (new Commentaire())
                ->setContenu($contenu)
                ->setAuteur($auteur)
                ->setCreatedAt($last);
            $ticket->addCommentaire($commentaire);
            $manager->persist($commentaire);
        }

        return $last;
    }

    /** Répartition : 25 % faible, 40 % normale, 25 % haute, 10 % urgente. */
    private function pickPriorite(array $priorites): Priorite
    {
        $roll = $this->faker->numberBetween(1, 100);

        return match (true) {
            $roll <= 25 => $priorites[1],
            $roll <= 65 => $priorites[2],
            $roll <= 90 => $priorites[3],
            default => $priorites[4],
        };
    }

    /** Répartition : 25 % ouvert, 30 % en cours, 25 % résolu, 20 % fermé. */
    private function pickStatus(): TicketStatus
    {
        $roll = $this->faker->numberBetween(1, 100);

        return match (true) {
            $roll <= 25 => TicketStatus::Ouvert,
            $roll <= 55 => TicketStatus::EnCours,
            $roll <= 80 => TicketStatus::Resolu,
            default => TicketStatus::Ferme,
        };
    }

    /** L'agent de démonstration (agent@app.com) reçoit environ 40 % des tickets. */
    private function pickAgent(array $agents): User
    {
        return $this->faker->boolean(40)
            ? $agents[0]
            : $this->faker->randomElement(array_slice($agents, 1));
    }
}