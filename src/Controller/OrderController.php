<?php
/*
 * This file is part of the F0ska/AutoGridTest package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridTestBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Factory\AutoGridFactory;
use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use F0ska\AutoGridTestBundle\Security\SalesOrderVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Uuid;

final class OrderController extends AbstractController
{
    #[Route('/orders', name: 'auto_grid_test_orders')]
    public function index(AutoGridFactory $factory, string $_theme): Response
    {
        $grid = $factory->create(
            SalesOrder::class,
            gridId: 'orders',
            routePrefix: 'auto_grid_test_orders_',
            routeParameters: ['_theme' => $_theme]
        );

        return $grid->getResponse() ?? $this->render('@F0skaAutoGridTest/orders/index.html.twig', ['grid' => $grid]);
    }

    /**
     * Receives the delete button of the grid.
     */
    #[Route('/orders/cancel', name: 'auto_grid_test_orders_cancel', methods: ['POST'])]
    public function cancel(
        Request $request,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager
    ): Response {
        $form = $formFactory->createNamedBuilder('delete-orders')
            ->add('id', HiddenType::class, ['constraints' => [new NotBlank(), new Uuid()]])
            ->getForm()
            ->handleRequest($request);
        $order = $form->isSubmitted() && $form->isValid()
            ? $entityManager->find(SalesOrder::class, $form->get('id')->getData())
            : null;

        if ($order !== null && $this->isGranted(SalesOrderVoter::CANCEL, $order)) {
            $order->setStatus(OrderStatus::Cancelled);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Order %s is cancelled.', $order->getNumber()));
        } else {
            $this->addFlash('danger', 'This order cannot be cancelled.');
        }

        return $this->redirectToRoute('auto_grid_test_orders', ['_theme' => $request->attributes->get('_theme')]);
    }

    #[Route('/orders/picking-list', name: 'auto_grid_test_orders_picking_list', methods: ['GET'])]
    public function pickingList(EntityManagerInterface $entityManager): Response
    {
        return $this->render('@F0skaAutoGridTest/orders/picking_list.html.twig', [
            'orders' => $entityManager->getRepository(SalesOrder::class)
                ->findBy(['status' => OrderStatus::Packing], ['number' => 'ASC']),
        ]);
    }

    #[Route('/orders/{id:order}/packing-slip', name: 'auto_grid_test_orders_packing_slip', methods: ['GET'])]
    public function packingSlip(SalesOrder $order): Response
    {
        $this->denyAccessUnlessGranted(SalesOrderVoter::SHIP, $order);

        return $this->render('@F0skaAutoGridTest/orders/packing_slip.html.twig', ['order' => $order]);
    }

    #[Route('/orders/export/{file<orders-\w+\.csv>}', name: 'auto_grid_test_orders_export', methods: ['GET'])]
    public function export(string $file): Response
    {
        $path = sys_get_temp_dir() . '/' . $file;
        if (!is_file($path)) {
            throw $this->createNotFoundException('The export is not available any more.');
        }

        return $this->file($path, 'orders.csv')->deleteFileAfterSend();
    }
}
