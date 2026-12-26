<?php

namespace Drupal\utm_dot_codes\Enum;

/**
 * Enumeration of shortener features.
 */
enum LinkShortenerFeature: string {
  case Shorten = 'shorten';
  case Domains = 'domains';
}
