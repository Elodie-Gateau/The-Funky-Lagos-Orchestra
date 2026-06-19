<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\RichSnippetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AppController extends AbstractController
{
    public function __construct(
        private readonly RichSnippetService $richSnippetService,
    ) {}

    #[Route('/{vueRouting}',
        name: 'app',
        requirements: ['vueRouting' => '^(?!api).*'],
        defaults: ['vueRouting' => null]
    )]
    public function index(): Response
    {
        return $this->render('base.html.twig', [
            'jsonLd' => $this->richSnippetService->build(),
        ]);
    }
}
