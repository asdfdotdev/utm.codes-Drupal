<?php

namespace Drupal\utm_dot_codes_social_test\Plugin\Social;

use Drupal\utm_dot_codes\Plugin\SocialBase;
use Drupal\utm_dot_codes\Attribute\SocialAttribute;

/**
 * Creates a testable social option.
 *
 * @see \Drupal\utm_dot_codes\Plugin\SocialInterface
 * @see \Drupal\utm_dot_codes\Plugin\SocialBase
 */
#[SocialAttribute(
  id: 'utm_dot_codes_social_mysocial',
  label: 'My Social',
  value: 'mysocial',
  css_class: 'fa-solid fa-vial-circle-check'
)]
class MySocial extends SocialBase {}
