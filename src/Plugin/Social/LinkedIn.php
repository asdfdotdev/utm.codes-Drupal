<?php

namespace Drupal\utm_dot_codes\Plugin\Social;

use Drupal\utm_dot_codes\Plugin\SocialBase;
use Drupal\utm_dot_codes\Attribute\SocialAttribute;

/**
 * Creates a social option for LinkedIn.
 *
 * @see \Drupal\utm_dot_codes\Plugin\SocialInterface
 * @see \Drupal\utm_dot_codes\Plugin\SocialBase
 */
#[SocialAttribute(
  id: 'utm_dot_codes_social_linkedin',
  label: 'LinkedIn',
  value: 'linkedin',
  css_class: 'fa-brands fa-linkedin',
)]
class LinkedIn extends SocialBase {}
