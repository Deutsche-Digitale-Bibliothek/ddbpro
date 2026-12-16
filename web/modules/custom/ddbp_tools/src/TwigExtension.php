<?php

namespace Drupal\ddbp_tools;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Mail\MailFormatHelper;
use Drupal\Core\Path\CurrentPathStack;
use Drupal\datetime\Plugin\Field\FieldType\DateTimeItemInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Twig helpers for DDBpro content, links and file sizes.
 */
class TwigExtension extends AbstractExtension {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly CurrentPathStack $currentPath,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFunctions(): array {
    return [
      new TwigFunction('get_faq', [$this, 'getFaq']),
      new TwigFunction('get_nodes', [$this, 'getNodes']),
      new TwigFunction('get_latest_events', [$this, 'getLatestEvents']),
      new TwigFunction('get_current_path', [$this, 'getCurrentPath']),
      new TwigFunction('calendar_link_multiple', [$this, 'calendarLinkMultiple']),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFilters(): array {
    return [new TwigFilter('format_bytes', [$this, 'formatBytes'])];
  }

  /**
   * Builds the iCalendar download for a selection of events.
   *
   * All-day end dates are exclusive, just like timed end dates.
   */
  public function calendarLinkMultiple(array $data): string {
    $berlin = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Berlin'));
    $lines = [
      'BEGIN:VCALENDAR',
      'VERSION:2.0',
      'PRODID:-//Deutsche Digitale Bibliothek//DDBpro//DE',
      'X-WR-CALNAME:Termine von DDBpro',
    ];

    foreach ($data as $key => $value) {
      // Keep the identifiers of previously exported lists.
      $uid = $value['uid'] ?? md5(sprintf(
        '%s%s%s%s',
        $value['title'],
        $value['description'],
        $value['location'],
        $value['start_date'],
      )) . $key;

      $lines[] = 'BEGIN:VEVENT';
      $lines[] = 'UID:' . $uid;
      $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z', $value['changed'] ?? NULL);
      $lines[] = 'SUMMARY:' . self::calendarText($value['title']);
      if (!empty($value['all_day'])) {
        $lines[] = 'DTSTART;VALUE=DATE:' . $berlin->setTimestamp($value['start_date'])->format('Ymd');
        $lines[] = 'DTEND;VALUE=DATE:' . $berlin->setTimestamp($value['end_date'])->format('Ymd');
      }
      else {
        $lines[] = 'DTSTART:' . gmdate('Ymd\THis\Z', $value['start_date']);
        $lines[] = 'DTEND:' . gmdate('Ymd\THis\Z', $value['end_date']);
      }
      if (!empty($value['description'])) {
        $description = MailFormatHelper::htmlToText($value['description']);
        $lines[] = 'DESCRIPTION:' . self::calendarText(trim($description));
      }
      if (!empty($value['location'])) {
        $lines[] = 'LOCATION:' . self::calendarText(trim($value['location']));
      }
      $lines[] = 'END:VEVENT';
    }

    $lines[] = 'END:VCALENDAR';
    $ical = '';
    foreach ($lines as $line) {
      // Fold at 75 octets without splitting a UTF-8 character (RFC 5545).
      while (strlen($line) > 75) {
        $part = mb_strcut($line, 0, 75, 'UTF-8');
        $ical .= $part . "\r\n";
        $line = ' ' . substr($line, strlen($part));
      }
      $ical .= $line . "\r\n";
    }

    return 'data:text/calendar;charset=utf-8;base64,' . base64_encode($ical);
  }

  /**
   * Escapes plain text for an iCalendar property.
   */
  private static function calendarText(string $text): string {
    return strtr($text, [
      '\\' => '\\\\',
      ';' => '\;',
      ',' => '\,',
      "\r\n" => '\n',
      "\r" => '\n',
      "\n" => '\n',
    ]);
  }

  /**
   * Return CT FAQ content referencing taxonomy term ID (or its children).
   *
   * @param string|int $tid
   * @param bool $deep
   *
   * @return array
   */
  public function getFaq($tid, $deep = FALSE): array {
    if (!isset($tid)) return [];
    $data = [];
    $node_storage = $this->entityTypeManager->getStorage('node');
    $term_storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $term = $term_storage->load($tid);
    // Return early if term does not exist.
    if (!$term) {
      return [];
    }
    // Get term name for header.
    $data['term'] = $term->getName();
    // Prepare query.
    $query = $node_storage->getQuery();
    $query->condition('type', 'faq')
          ->condition('status', 1)
          ->sort('field_weight', 'ASC')
          ->sort('title', 'ASC');
    // Get term children and check for any matches, if deep is set to true.
    if ($deep) {
      $child_ids = array_keys($term_storage->loadChildren($tid));
      // Include parent term for best result coverage.
      // This would also prevent QueryExceptions in case $tid has no children.
      $child_ids[] = $tid;
      $query->condition('field_faq_category', $child_ids, 'IN');
    } else {
      // Otherwise check for a direct match with tid.
      $query->condition('field_faq_category', $tid);
    }
    $nids = $query->accessCheck(TRUE)->execute();
    $nodes = $node_storage->loadMultiple($nids);

    foreach ($nodes as $node) {
      $data['items'][] = [
        'title' => $node->getTitle(),
        'content' => $node->get('field_answer')->view('full'),
      ];
    }

    return $data;
  }

  /**
   * Get nodes of CTs.
   *
   * @param string $type
   * @param string $id
   *
   * @return array
   */
  public function getNodes($type, $id = null): array {
    $data = [];
    $storage = $this->entityTypeManager->getStorage('node');
    $query = $storage->getQuery();
    $query->condition('type', $type)->condition('status', 1);

    if ($id) {
      $query->condition('nid', $id, 'NOT IN');
    }

    // sorting
    switch ($type) {
      case 'aggregator_portrait':
        $query->sort('title', 'ASC');
        break;
      case 'department':
        $query->sort('field_weight');
        break;

      default:
        break;
    }

    $nids = $query->accessCheck(TRUE)->execute();

    if ($type === 'aggregator_portrait') {
      // add current to the first position
      array_unshift($nids, $id);
    }

    $nodes = $storage->loadMultiple($nids);
    foreach ($nodes as $node) {
      $data[] = $this->entityTypeManager->getViewBuilder('node')->view($node, 'teaser_mini');
    }

    return $data;
  }

  /**
   * Get latest upcoming N CT Events.
   *
   * @param int $count
   *
   * @return array
   */
  public function getLatestEvents($count = 3): array {
    $data = [];
    $now = new DrupalDateTime('now');
    $now->setTimezone(new \DateTimeZone(DateTimeItemInterface::STORAGE_TIMEZONE));
    $storage = $this->entityTypeManager->getStorage('node');
    $query = $storage->getQuery();
    $or = $query->orConditionGroup()
      ->condition('field_date.value', $now->format(DateTimeItemInterface::DATETIME_STORAGE_FORMAT), '>=')
      ->condition('field_date.end_value', $now->format(DateTimeItemInterface::DATETIME_STORAGE_FORMAT), '>=');
    $nids = $query->accessCheck(TRUE)
                  ->condition('type', 'event')
                  ->condition('status', 1)
                  ->condition($or)
                  ->sort('field_date.value')
                  ->pager($count)
                  ->execute();
    $nodes = $storage->loadMultiple($nids);

    foreach ($nodes as $node) {
      $data[] = $this->entityTypeManager->getViewBuilder('node')->view($node, 'teaser');
    }

    return $data;
  }

  /**
   * Formats the file size in megabytes for the media templates.
   */
  public function formatBytes($bytes, $precision = 2): string {
    return number_format(max($bytes, 0) / (1024 ** 2), $precision, ',', '.') . ' MB';
  }

  /**
   * Get current path.
   *
   * @return string
   */
  public function getCurrentPath(): string {
    return $this->currentPath->getPath();
  }
}
