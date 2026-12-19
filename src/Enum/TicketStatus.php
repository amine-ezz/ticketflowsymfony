<?php
namespace App\Enum;
enum TicketStatus: string
{
    case Ouvert = 'ouvert';
    case EnCours = 'en_cours';
    case Resolu = 'resolu';
    case Ferme = 'ferme';


    public function label(): string
    {
        return 'ticket.status.' . $this->value;
    }

    public function badge(): string
    {
        return match ($this) {
            self::Ouvert => 'primary',
            self::EnCours => 'warning',
            self::Resolu => 'success',
            self::Ferme => 'secondary',
        };
    }

    public function isClosed(): bool
    {
        return $this === self::Ferme;
    }

    
    public function isOpen(): bool
    {
        return $this === self::Ouvert || $this === self::EnCours;
    }
}