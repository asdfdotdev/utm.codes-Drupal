<?php

namespace Drupal\utm_dot_codes\Attribute;

use Drupal\Component\Plugin\Attribute\AttributeBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;

/**
 * Defines a Link Shortener attribute for enabling custom shortener services.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class LinkShortenerAttribute extends AttributeBase {

  /**
   * Constructs a new custom plugin attribute instance.
   *
   * @param string $id
   *   Unique, machine-readable plugin ID.
   * @param string|\Drupal\Core\StringTranslation\TranslatableMarkup $label
   *   Human-readable name of the plugin displayed in the admin console.
   * @param string|\Drupal\Core\StringTranslation\TranslatableMarkup|null $description
   *   Human-readable name of the plugin displayed in the admin console.
   * @param array<LinkShortenerFeature> $features
   *   The link shortener features supported by the plugin.
   * @param string $api_url
   *   The url (hostname and protocol) of the shortener API.
   * @param array $endpoints
   *   The api endpoints for each supported feature.
   */
  public function __construct(
    public readonly string $id = '',
    public readonly string|TranslatableMarkup $label = '',
    public readonly string|TranslatableMarkup|null $description = '',
    public readonly array $features = [LinkShortenerFeature::Shorten],
    public readonly string $api_url = '',
    public readonly array $endpoints = [],
  ) {}

}
