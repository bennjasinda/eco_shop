<?php
namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Form\CheckoutType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class CheckoutController extends AbstractController
{
    /**
     * @Route("/checkout", name="checkout")
     */
    public function index(Request $request, SessionInterface $session, EntityManagerInterface $em, ProductRepository $productRepository): Response
    {
        // Vérifier si l'utilisateur est connecté
        if (!$this->getUser()) {
            $this->addFlash('warning', 'Vous devez vous connecter pour passer commande.');
            return $this->redirectToRoute('app_login');
        }

        $cart = $session->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('warning', 'Votre panier est vide.');
            return $this->redirectToRoute('cart_show');
        }

        $order = new Order();
        $order->setCreatedAt(new \DateTime());

        // Pré-remplir les champs si l'utilisateur est connecté
        $user = $this->getUser();
        $order->setEmail($user->getEmail());
        // Vous pouvez ajouter d'autres champs si vous les stockez dans votre entité User

        $form = $this->createForm(CheckoutType::class, $order);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($cart as $productId => $quantity) {
                $product = $productRepository->find($productId);

                if (!$product) {
                    continue;
                }

                $orderItem = new OrderItem();
                $orderItem->setProduct($product);
                $orderItem->setQuantity($quantity);
                $orderItem->setPrice($product->getPrice());
                $orderItem->setPurchaseOrder($order);

                $em->persist($orderItem);
                $order->addOrderItem($orderItem);
            }

            $em->persist($order);
            $em->flush();

            $session->remove('cart');
            $this->addFlash('success', 'Commande passée avec succès !');

            return $this->redirectToRoute('home');
        }

        return $this->render('checkout/index.html.twig', [
            'form' => $form->createView(),
            'cart' => $cart,
        ]);
    }
}