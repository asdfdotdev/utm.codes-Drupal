<?php

namespace Drupal\utm_dot_codes\Attribute;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines a Social attribute for configuring custom social sources.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class SocialAttribute extends AttributeBase {

  /**
   * Constructs a new custom plugin attribute instance.
   *
   * @param string $id
   *   Unique, machine-readable plugin ID.
   * @param string|\Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   Human-readable name of the plugin displayed in the admin console.
   * @param string $value
   *   Utm source parameter value to be used when constructing social links.
   * @param string $css_class
   *   Font Awesome css class for the social option, displayed in config form.
   */
  public function __construct(
    public readonly string $id = '',
    public readonly string|TranslatableMarkup $label = '',
    public readonly string $value = '',
    public readonly string $css_class = '',
  ) {}

}
