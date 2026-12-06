<?php

namespace App\Service;

use App\Entity\Service;
use App\Repository\ServiceRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Gestion du panier de soins dentaires en session.
 */
class PanierService
{
    private const SESSION_KEY = 'cabinet_panier_soins';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ServiceRepository $serviceRepository,
    ) {
    }

    /**
     * @return array<int, int> [serviceId => quantity]
     */
    private function getRawCart(): array
    {
        $session = $this->requestStack->getSession();

        return $session->get(self::SESSION_KEY, []);
    }

    public function add(int $serviceId): void
    {
        $cart = $this->getRawCart();
        $cart[$serviceId] = ($cart[$serviceId] ?? 0) + 1;
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function decrement(int $serviceId): void
    {
        $cart = $this->getRawCart();
        if (!isset($cart[$serviceId])) {
            return;
        }

        if ($cart[$serviceId] > 1) {
            --$cart[$serviceId];
        } else {
            unset($cart[$serviceId]);
        }

        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function remove(int $serviceId): void
    {
        $cart = $this->getRawCart();
        unset($cart[$serviceId]);
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    /**
     * @return array<int, array{service: Service, quantite: int, sousTotal: float}>
     */
    public function getItems(): array
    {
        $items = [];
        foreach ($this->getRawCart() as $serviceId => $quantite) {
            $service = $this->serviceRepository->find($serviceId);
            if ($service instanceof Service && $service->isDisponible()) {
                $items[] = [
                    'service' => $service,
                    'quantite' => (int) $quantite,
                    'sousTotal' => ((float) $service->getTarif()) * (int) $quantite,
                ];
            }
        }

        return $items;
    }

    public function getTotal(): float
    {
        $total = 0.0;
        foreach ($this->getItems() as $item) {
            $total += $item['sousTotal'];
        }

        return $total;
    }

    public function getCount(): int
    {
        return array_sum($this->getRawCart());
    }
}
