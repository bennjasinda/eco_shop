<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Category;
use App\Entity\User;
use App\Form\ProductType;
use App\Form\CategoryType;
use App\Form\UserType;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\IsGranted;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

/**
 * @Route("/admin")
 * @IsGranted("ROLE_ADMIN", statusCode=404, message="Resource not found")
 */
class AdminController extends AbstractController
{
    /**
     * @Route("/", name="admin_home")
     */
    public function index(): Response
    {
        return $this->render('admin/home.html.twig');
    }


    /**
     * @Route("/products", name="admin_products")
     */
    public function showProducts(ProductRepository $repository): Response
    {
        return $this->render('admin/product_list.html.twig', [
            'products' => $repository->findBy([], ['id' => 'ASC']) 

        ]);
    }

    /**
     * @Route("/product/add", name="admin_product_add")
     */
    public function addProduct(Request $request, EntityManagerInterface $em): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($product);
            $em->flush();
            
            $this->addFlash('success', 'Product created successfully');
            return $this->redirectToRoute('admin_products');
        }

        return $this->render('admin/product_form.html.twig', [
            'form' => $form->createView(),
            'product' => $product,
        ]);
    }

    /**
     * @Route("/product/edit/{id}", name="admin_product_edit", requirements={"id"="\d+"})
     */
    public function editProduct(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($form->get('imageFile')->getData() === null && $request->request->get('remove_image')) {
                $product->setImageName(null);
            }

            if ($form->get('imageFile')->getData()) {
                $product->setUpdatedAt(new \DateTime());
            }

            $em->flush();

            $this->addFlash('success', 'Product updated successfully');
            return $this->redirectToRoute('admin_products');
        }

        return $this->render('admin/product_form.html.twig', [
            'form' => $form->createView(),
            'product' => $product,
        ]);
    }

    /**
     * @Route("/product/delete/{id}", name="admin_product_delete", methods={"POST"}, requirements={"id"="\d+"})
     */
    public function deleteProduct(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token');
            return $this->redirectToRoute('admin_products');
        }

        foreach ($product->getOrderItems() as $orderItem) {
            $em->remove($orderItem);
        }

        $em->remove($product);
        $em->flush();

        $this->addFlash('success', 'Product deleted successfully');
        return $this->redirectToRoute('admin_products');
    }



    /**
     * @Route("/categories", name="admin_categories")
     */
    public function showCategories(CategoryRepository $repository): Response
    {
        return $this->render('admin/category_list.html.twig', [
            'categories' => $repository->findBy([], ['id' => 'DESC'])
        ]);
    }

    /**
     * @Route("/category/add", name="admin_category_add")
     */
    public function addCategory(Request $request, EntityManagerInterface $em): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            $em->flush();

            $this->addFlash('success', 'Category created successfully');
            return $this->redirectToRoute('admin_categories');
        }

        return $this->render('admin/category_form.html.twig', [
            'form' => $form->createView(),
            'category' => $category,
        ]);
    }

    /**
 * @Route("/category/edit/{id}", name="admin_category_edit", requirements={"id"="\d+"})
 */
public function editCategory(Category $category, Request $request, EntityManagerInterface $em): Response
{
    $form = $this->createForm(CategoryType::class, $category);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $em->flush();
        $this->addFlash('success', 'Category updated successfully');
        return $this->redirectToRoute('admin_categories');
    }

    return $this->render('admin/category_form.html.twig', [
        'form' => $form->createView(),
        'category' => $category,
    ]);
}


/**
 * @Route("/category/delete/{id}", name="admin_category_delete", methods={"POST"}, requirements={"id"="\d+"})
 */
public function deleteCategory(Category $category, Request $request, EntityManagerInterface $em): Response
{
    if (!$this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
        $this->addFlash('error', 'Invalid CSRF token');
        return $this->redirectToRoute('admin_categories');
    }

    // Vérification : la catégorie a-t-elle des produits ?
    if (count($category->getProducts()) > 0) {
        $this->addFlash('error', 'Cannot delete this category because it contains products.');
        return $this->redirectToRoute('admin_categories');
    }

    $em->remove($category);
    $em->flush();

    $this->addFlash('success', 'Category deleted successfully');
    return $this->redirectToRoute('admin_categories');
}

 

    /**
     * @Route("/orders", name="admin_orders")
     */
    public function showOrders(OrderRepository $repository): Response
    {
        return $this->render('admin/order_list.html.twig', [
            'orders' => $repository->findBy([], ['id' => 'DESC'])
        ]);
    }



    /**
     * @Route("/users", name="admin_users")
     */
    public function showUsers(UserRepository $repository): Response
    {
        return $this->render('admin/user_list.html.twig', [
            'users' => $repository->findBy([], ['id' => 'DESC'])
        ]);
    }
    /**
 * @Route("/user/edit/{id}", name="admin_user_edit", requirements={"id"="\d+"})
 */
public function editUser(User $user, Request $request, EntityManagerInterface $em, UserPasswordEncoderInterface $passwordEncoder): Response
{
    $form = $this->createForm(UserType::class, $user);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $plainPassword = $form->get('password')->getData();
        if ($plainPassword) {
            $encoded = $passwordEncoder->encodePassword($user, $plainPassword);
            $user->setPassword($encoded);
        }

        $em->flush();

        $this->addFlash('success', 'User updated successfully');
        return $this->redirectToRoute('admin_users');
    }

    return $this->render('admin/user_form.html.twig', [
        'form' => $form->createView(),
        'user' => $user,
    ]);
}




    /**
     * @Route("/user/delete/{id}", name="admin_user_delete", methods={"POST"}, requirements={"id"="\d+"})
     */
    public function deleteUser(User $user, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token');
            return $this->redirectToRoute('admin_users');
        }

        $em->remove($user);
        $em->flush();

        $this->addFlash('success', 'User deleted successfully');
        return $this->redirectToRoute('admin_users');
    }
/**
 *
 * @Route("/order/mark-done/{id}", name="admin_order_mark_done", methods={"POST"})
 */
public function markOrderDone(\App\Entity\Order $order, Request $request, EntityManagerInterface $em): Response
{
    // Vérifier la validité du token CSRF
    if (!$this->isCsrfTokenValid('mark_done' . $order->getId(), $request->request->get('_token'))) {
        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirectToRoute('admin_orders');
    }

    // Modifier le statut de la commande
    $order->setStatus('done');

    // Persister la modification (optionnel si l'entité est déjà gérée)
    // $em->persist($order);

    // Sauvegarder les modifications en base
    $em->flush();

    $this->addFlash('success', 'Order marked as done.');

    // Rediriger vers la liste des commandes admin
    return $this->redirectToRoute('admin_orders');
}

/**
 * @Route("/order/delete/{id}", name="admin_order_delete", methods={"POST"})
 */
public function deleteOrder(\App\Entity\Order $order, Request $request, EntityManagerInterface $em): Response
{
    if (!$this->isCsrfTokenValid('delete' . $order->getId(), $request->request->get('_token'))) {
        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirectToRoute('admin_orders');
    }

    // Supprimer les OrderItems associés
    foreach ($order->getOrderItems() as $orderItem) {
        $em->remove($orderItem);
    }

    // Ensuite, supprimer la commande
    $em->remove($order);
    $em->flush();

    $this->addFlash('success', 'Order deleted successfully.');
    return $this->redirectToRoute('admin_orders');
}
/**
     * Ajout d'un utilisateur
     * 
     * @Route("/user/add", name="admin_user_add")
     */
    public function addUser(Request $request, EntityManagerInterface $em, UserPasswordEncoderInterface $passwordEncoder): Response
    {
        $user = new User();

        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('password')->getData();
            if ($plainPassword) {
                $encoded = $passwordEncoder->encodePassword($user, $plainPassword);
                $user->setPassword($encoded);
            }

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'User created successfully');
            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/user_form.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }


}