<?php

namespace App\Controller\Api;

use App\Entity\Like;
use App\Entity\Track;
use App\Repository\LikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class LikeController extends AbstractController
{
    public function __construct(
        private readonly LikeRepository $likeRepository,
        private readonly EntityManagerInterface $em,
    ){}

    #[Route('/track/{id}/like', methods: ['POST'])]
    public function toggleLike(Track $track,Request $request): JsonResponse
    {

        $token = $request->request->get('token');

        $existedLike = $this->likeRepository->findOneBy(['track' => $track, 'token' => $token]);

        if($existedLike){
            $this->em->remove($existedLike);
            $this->em->flush();
            return new JsonResponse(['success' => true]);
        }
        $like = new Like();
        $like->setTrack($track);
        $like->setToken($token);
        $this->em->persist($like);
        $this->em->flush();
        return new JsonResponse(['success' => true]);
    }

    #[Route('/track/{id}/likes', methods: ['GET'])]
    public function getLikes(Track $track): JsonResponse
    {
        $countLikes = $this->likeRepository->countByTrack($track);
        return new JsonResponse(['countLikes' => $countLikes]);
    }
}
