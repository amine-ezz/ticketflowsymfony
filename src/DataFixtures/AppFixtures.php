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
    // Delete all existing tickets and their comments
    $tickets = $manager->getRepository(Ticket::class)->findAll();

    foreach ($tickets as $ticket) {

        foreach ($ticket->getCommentaires() as $commentaire) {
            $manager->remove($commentaire);
        }

        $manager->remove($ticket);
    }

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