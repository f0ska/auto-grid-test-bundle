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

namespace F0ska\AutoGridTestBundle\Action;

use Doctrine\ORM\EntityManagerInterface;
use F0ska\AutoGridBundle\Action\AbstractEntityAction;
use F0ska\AutoGridBundle\Action\ActionTemplate;
use F0ska\AutoGridBundle\Grid\GridContext;
use F0ska\AutoGridBundle\Request\GridUrlGenerator;
use F0ska\AutoGridTestBundle\Entity\SalesOrder;
use F0ska\AutoGridTestBundle\Enum\OrderStatus;
use F0ska\AutoGridTestBundle\Form\ShipOrderType;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

/**
 * Action "ship": asks for the tracking number and closes the order.
 */
#[AsTaggedItem(index: 'ship')]
final class ShipOrderAction extends AbstractEntityAction
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly RequestStack $requestStack,
        private readonly EntityManagerInterface $entityManager,
        private readonly GridUrlGenerator $urlGenerator
    ) {
    }

    public function execute(GridContext $grid): Response|ActionTemplate
    {
        /** @var SalesOrder $order Loaded under the row rules of the action. */
        $order = $this->loadEntity($grid);
        $form = $this->formFactory->create(ShipOrderType::class, $order, [
            'action' => $this->urlGenerator->generate($grid, 'ship'),
        ]);
        $form->handleRequest($this->requestStack->getCurrentRequest());

        if (!$form->isSubmitted() || !$form->isValid()) {
            return new ActionTemplate('@F0skaAutoGridTest/orders/ship.html.twig', [
                'entity' => $order,
                'form' => $form->createView(),
            ]);
        }

        $order->setStatus(OrderStatus::Shipped);
        $this->entityManager->flush();

        return new RedirectResponse($this->urlGenerator->generate($grid, 'grid'));
    }
}
