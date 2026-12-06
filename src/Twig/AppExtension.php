<?php

namespace App\Twig;

use App\Service\PanierService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(private readonly PanierService $panierService)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('panier_count', [$this, 'getPanierCount']),
        ];
    }

    public function getPanierCount(): int
    {
        try {
            return $this->panierService->getCount();
        } catch (\Throwable) {
            return 0;
        }
    }
}
