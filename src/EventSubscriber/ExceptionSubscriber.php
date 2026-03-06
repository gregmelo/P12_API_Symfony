<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Abonne global pour transformer les exceptions en réponses JSON cohérentes.
 */
class ExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 0],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $throwable = $event->getThrowable();

        // Si c'est déjà une HttpException, on reprend le code/status
        if ($throwable instanceof HttpExceptionInterface) {
            $statusCode = $throwable->getStatusCode();
            $headers = $throwable->getHeaders();
        } else {
            // Par défaut on masque les détails et on renvoie 500
            $statusCode = JsonResponse::HTTP_INTERNAL_SERVER_ERROR;
            $headers = [];
        }

        $data = [
            'error' => $throwable->getMessage() ?: 'Une erreur est survenue.',
        ];

        $response = new JsonResponse($data, $statusCode, $headers);

        $event->setResponse($response);
    }
}
