<?php

namespace Drupal\ddbp_tools\EventSubscriber;

use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Prevents anonymous visitors from opening overview teasers as standalone pages.
 */
final class OverviewTeaserAccessSubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly RouteMatchInterface $routeMatch,
    private readonly AccountInterface $currentUser,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [KernelEvents::RESPONSE => 'checkAccess'];
  }

  /**
   * Leaves embedded teasers and error pages alone.
   */
  public function checkAccess(ResponseEvent $event): void {
    if (!$event->isMainRequest() || $event->getRequest()->attributes->get('exception') !== NULL || !$this->currentUser->isAnonymous()) {
      return;
    }

    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface && $node->bundle() === 'overview_teaser') {
      throw new AccessDeniedHttpException();
    }
  }

}
