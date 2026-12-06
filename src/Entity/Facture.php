<?php

namespace App\Entity;

use App\Repository\FactureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FactureRepository::class)]
class Facture
{
    public const STATUT_IMPAYEE = 'impayee';
    public const STATUT_PAYEE = 'payee';
    public const STATUT_ANNULEE = 'annulee';

    public const STATUTS = [
        'Impayée' => self::STATUT_IMPAYEE,
        'Payée' => self::STATUT_PAYEE,
        'Annulée' => self::STATUT_ANNULEE,
    ];

    public const MODES_PAIEMENT = [
        'Carte bancaire' => 'carte',
        'Espèces au cabinet' => 'especes',
        'Virement bancaire' => 'virement',
        'Prise en charge mutuelle' => 'mutuelle',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30, unique: true)]
    private string $numero;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Positive(message: 'Le montant doit être positif.')]
    private ?string $montant = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice(choices: [
        self::STATUT_IMPAYEE,
        self::STATUT_PAYEE,
        self::STATUT_ANNULEE,
    ])]
    private string $statut = self::STATUT_IMPAYEE;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Choice(choices: ['carte', 'especes', 'virement', 'mutuelle', null])]
    private ?string $modePaiement = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateEmission;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $datePaiement = null;

    #[ORM\OneToOne(inversedBy: 'facture')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Le rendez-vous associé est obligatoire.')]
    private ?RendezVous $rendezVous = null;

    public function __construct()
    {
        $this->dateEmission = new \DateTimeImmutable();
        $this->numero = 'FAC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;

        return $this;
    }

    public function getMontant(): ?string
    {
        return $this->montant;
    }

    public function setMontant(string $montant): static
    {
        $this->montant = $montant;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getStatutLabel(): string
    {
        return match ($this->statut) {
            self::STATUT_IMPAYEE => 'Impayée',
            self::STATUT_PAYEE => 'Payée',
            self::STATUT_ANNULEE => 'Annulée',
            default => $this->statut,
        };
    }

    public function getStatutBadgeClass(): string
    {
        return match ($this->statut) {
            self::STATUT_IMPAYEE => 'bg-warning text-dark',
            self::STATUT_PAYEE => 'bg-success',
            self::STATUT_ANNULEE => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function getModePaiement(): ?string
    {
        return $this->modePaiement;
    }

    public function setModePaiement(?string $modePaiement): static
    {
        $this->modePaiement = $modePaiement;

        return $this;
    }

    public function getDateEmission(): \DateTimeImmutable
    {
        return $this->dateEmission;
    }

    public function setDateEmission(\DateTimeImmutable $dateEmission): static
    {
        $this->dateEmission = $dateEmission;

        return $this;
    }

    public function getDatePaiement(): ?\DateTimeImmutable
    {
        return $this->datePaiement;
    }

    public function setDatePaiement(?\DateTimeImmutable $datePaiement): static
    {
        $this->datePaiement = $datePaiement;

        return $this;
    }

    public function getRendezVous(): ?RendezVous
    {
        return $this->rendezVous;
    }

    public function setRendezVous(?RendezVous $rendezVous): static
    {
        $this->rendezVous = $rendezVous;

        return $this;
    }
}
