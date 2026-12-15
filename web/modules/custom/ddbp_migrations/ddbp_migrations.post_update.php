<?php

/**
 * @file
 * Post update hooks for the ddbp_migrations module.
 */

use Drupal\Component\Utility\Html;

/**
 * Ensures imported glossary body fields are rendered as HTML.
 */
function ddbp_migrations_post_update_glossary_body_format(&$sandbox = NULL) {
  $storage = \Drupal::entityTypeManager()->getStorage('node');
  $nids = $storage->getQuery()
    ->condition('type', 'glossary_term')
    ->accessCheck(FALSE)
    ->execute();

  if (!$nids) {
    return 'No glossary terms found.';
  }

  $updated = 0;
  foreach ($storage->loadMultiple($nids) as $node) {
    if ($node->get('body')->isEmpty()) {
      continue;
    }

    $body = $node->get('body')->first();
    if ($body->format === 'basic_html') {
      continue;
    }

    $node->set('body', [
      'value' => $body->value,
      'summary' => $body->summary,
      'format' => 'basic_html',
    ]);
    $node->save();
    $updated++;
  }

  return sprintf('Updated the body text format for %d glossary terms.', $updated);
}

/**
 * Decodes entity-encoded HTML in glossary body fields stored incorrectly.
 *
 * The source API has always delivered HTML tags entity-encoded inside XML
 * <note> elements (e.g. &lt;a href=&quot;...&quot;&gt;). The migrate_plus XML
 * parser used to decode these entities automatically before passing the value
 * to TransformLinks. After the Drupal 11.3.x update this automatic decoding no
 * longer happens, so TransformLinks received the raw entity-encoded string,
 * found no <a> elements, and stored the entities literally in body/value.
 * Drupal then rendered the entities as visible text instead of HTML.
 *
 * This hook is a PARTIAL fix: it decodes the entities so that links are
 * rendered as HTML again. However, internal glossary links will still point to
 * the external vocnet URIs and external links will lack target="_blank" and
 * data-tooltip attributes. A full migration re-import is required to restore
 * all link attributes correctly:
 *   php vendor/bin/dr php:eval 'ddbp_migrations_glossary();'
 */
function ddbp_migrations_post_update_glossary_body_decode_html(&$sandbox = NULL) {
  $storage = \Drupal::entityTypeManager()->getStorage('node');
  $nids = $storage->getQuery()
    ->condition('type', 'glossary_term')
    ->accessCheck(FALSE)
    ->execute();

  if (!$nids) {
    return 'No glossary terms found.';
  }

  $updated = 0;
  foreach ($storage->loadMultiple($nids) as $node) {
    if ($node->get('body')->isEmpty()) {
      continue;
    }

    $body = $node->get('body')->first();
    $body_value = $body->value;
    if ($body_value === NULL) {
      // The summary can be populated even when the body has no value.
      continue;
    }

    $decoded_value = _ddbp_migrations_decode_glossary_html($body_value);
    if ($decoded_value === $body_value) {
      continue;
    }

    $node->set('body', [
      'value' => $decoded_value,
      'summary' => $body->summary,
      'format' => $body->format ?: 'basic_html',
    ]);
    $node->save();
    $updated++;
  }

  return sprintf('Decoded entity-encoded HTML in body field for %d glossary terms.', $updated);
}

/**
 * Restores encoded glossary markup without decoding examples in existing HTML.
 */
function _ddbp_migrations_decode_glossary_html(string $value): string {
  if (!str_contains($value, '&lt;') || strip_tags($value) !== $value) {
    return $value;
  }

  // A comparison or a single escaped tag is not an encoded glossary entry.
  $decoded = Html::decodeEntities($value);
  return preg_match('~<(a|p|ul|ol|li|strong|em|b|i)\b[^>]*>.*?</\1\s*>~is', $decoded)
    ? $decoded
    : $value;
}
