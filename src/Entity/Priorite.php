<?php

namespace App\Entity;

use App\Repository\PrioriteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PrioriteRepository::class)]
#[UniqueEntity(fields: ['niveau'])]
class Priorite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 50)]
    private ?string $libelle = null;

    /** 1 (faible) à 4 (urgent) : un niveau = une priorité. */
    #[ORM\Column(type: Types::SMALLINT, unique: true)]
    #[Assert\NotNull]
    #[Assert\Range(min: 1, max: 4)]
    private ?int $niveau = null;

    /** Couleur hexadécimale du badge, par exemple #DC3545. */
    #[ORM\Column(length: 7)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^#[0-9A-Fa-f]{6}$/')]
    private ?string $couleur = null;

    /** Délai de traitement cible, en heures. */
    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $delaiHeures = null;

    /** @var Collection<int, Ticket> */
    #[ORM\OneToMany(mappedBy: 'priorite', targetEntity: Ticket::class)]
    private Collection $tickets;

    public function __construct()
    {
        $this->tickets = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getNiveau(): ?int
    {
        return $this->niveau;
    }

    public function setNiveau(int $niveau): static
    {
        $this->niveau = $niveau;

        return $this;
    }

    public function getCouleur(): ?string
    {
        return $this->couleur;
    }

    public function setCouleur(string $couleur): static
    {
        $this->couleur = $couleur;

        return $this;
    }

    public function getDelaiHeures(): ?int
    {
        return $this->delaiHeures;
    }

    public function setDelaiHeures(int $delaiHeures): static
    {
        $this->delaiHeures = $delaiHeures;

        return $this;
    }

    /** @return Collection<int, Ticket> */
    public function getTickets(): Collection
    {
        return $this->tickets;
    }

    public function __toString(): string
    {
        return (string) $this->libelle;
    }
}