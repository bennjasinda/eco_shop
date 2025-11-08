<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;
use App\Form\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserInterface;

class ProfileController extends AbstractController
{
    /**
     * @Route("/profile", name="user_profile")
     */
    public function profile(): Response
    {
        // Récupérer l'utilisateur connecté
        $user = $this->getUser();

        if (!$user) {
            // Rediriger vers login si non connecté
            return $this->redirectToRoute('app_login');
        }

        return $this->render('profile.html.twig', [
            'user' => $user
        ]);
    }

    /**
     * @Route("/profile/edit", name="user_profile_edit")
     */
    public function edit(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Profile updated successfully.');
            return $this->redirectToRoute('user_profile');
        }

        return $this->render('profile_edit.html.twig', [
            'form' => $form->createView()
        ]);
    }

    /**
     * @Route("/profile/delete", name="user_profile_delete", methods={"POST"})
     */
    public function delete(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        $em->remove($user);
        $em->flush();

        $this->container->get('security.token_storage')->setToken(null);

        return $this->redirectToRoute('app_logout');
    }

}
