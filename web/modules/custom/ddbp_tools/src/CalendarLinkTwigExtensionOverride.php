<?php

namespace Drupal\ddbp_tools;

use Drupal\calendar_link\Twig\CalendarLinkTwigExtension;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Uses Berlin local time for Drupal dates in calendar links.
 */
class CalendarLinkTwigExtensionOverride extends CalendarLinkTwigExtension {

  public function __construct(
    private readonly CalendarLinkTwigExtension $originalService,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function calendarLink(string $type, mixed $title, mixed $from, mixed $to, mixed $all_day = FALSE, mixed $description = '', mixed $address = ''): string {
    return $this->originalService->calendarLink(
      $type,
      $title,
      $this->localizeDate($from),
      $this->localizeDate($to),
      $all_day,
      $description,
      $address,
    );
  }

  /**
   * getPhpDateTime() returns a copy. Leave other input types to calendar_link.
   */
  private function localizeDate(mixed $date): mixed {
    return $date instanceof DrupalDateTime
      ? $date->getPhpDateTime()->setTimezone(new \DateTimeZone('Europe/Berlin'))
      : $date;
  }

}
