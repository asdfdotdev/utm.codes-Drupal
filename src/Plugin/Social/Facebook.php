<?php

namespace Drupal\utm_dot_codes\Plugin\Social;

use Drupal\utm_dot_codes\Plugin\SocialBase;
use Drupal\utm_dot_codes\Attribute\SocialAttribute;

/**
 * Creates a social option for Facebook.
 *
 * @see \Drupal\utm_dot_codes\Plugin\SocialInterface
 * @see \Drupal\utm_dot_codes\Plugin\SocialBase
 */
#[SocialAttribute(
  id: 'utm_dot_codes_social_facebook',
  label: 'Facebook',
  value: 'facebook',
  css_class: 'fa-brands fa-facebook-f',
)]
class Facebook extends SocialBase {}
