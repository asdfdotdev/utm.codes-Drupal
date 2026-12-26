<?php

namespace Drupal\utm_dot_codes\Plugin\Social;

use Drupal\utm_dot_codes\Plugin\SocialBase;
use Drupal\utm_dot_codes\Attribute\SocialAttribute;

/**
 * Creates a social option for Instagram.
 *
 * @see \Drupal\utm_dot_codes\Plugin\SocialInterface
 * @see \Drupal\utm_dot_codes\Plugin\SocialBase
 */
#[SocialAttribute(
  id: 'utm_dot_codes_social_instagram',
  label: 'Instagram',
  value: 'instagram',
  css_class: 'fa-brands fa-instagram',
)]
class Instagram extends SocialBase {}
