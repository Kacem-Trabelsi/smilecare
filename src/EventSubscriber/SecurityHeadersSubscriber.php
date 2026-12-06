<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ajoute des en-têtes HTTP de sécurité (protection XSS, clickjacking, MIME sniffing).
 */
class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();
        $headers = $response->headers;

        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-XSS-Protection', '1; mode=block');

        // Évite d'interférer avec le Web Profiler en dev
        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/_profiler') && !str_starts_with($path, '/_wdt')) {
            $headers->set(
                'Content-Security-Policy',
                "default-src 'self'; " .
                "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
                "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; " .
                "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com data:; " .
                "img-src 'self' data: https:; " .
                "frame-ancestors 'self'; " .
                "form-action 'self'; " .
                "base-uri 'self';"
            );
        }
    }
}
