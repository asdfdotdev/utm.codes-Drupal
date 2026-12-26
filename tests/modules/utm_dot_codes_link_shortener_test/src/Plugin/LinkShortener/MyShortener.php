<?php

namespace Drupal\utm_dot_codes_link_shortener_test\Plugin\LinkShortener;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Plugin\LinkShortenerBase;
use Drupal\utm_dot_codes\Attribute\LinkShortenerAttribute;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;

/**
 * Shorten marketing links via the Rebrandly API.
 *
 * @see \Drupal\utm_dot_codes\Plugin\LinkShortenerInterface
 * @see \Drupal\utm_dot_codes\Plugin\LinkShortenerBase
 */
#[LinkShortenerAttribute(
  id: 'utm_dot_codes_link_shorten_myshortener',
  label: 'My Shortener',
  description: new TranslatableMarkup('Test shortener.'),
  features: [LinkShortenerFeature::Shorten, LinkShortenerFeature::Domains],
  api_url: 'https://api.test.tld/v1',
  endpoints: [
    LinkShortenerFeature::Shorten->value => '/my/links',
    LinkShortenerFeature::Domains->value => '/my/domains',
  ],
)]
class MyShortener extends LinkShortenerBase {

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getShortUrl(string $url, MarketingLink $marketingLink): string {
    return 'https://short.tld/abc123';
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getCustomDomains(): array {
    return [
      '' => 'short.tld - (default)',
      'custom-id-abc-123' => 'custom.domain.tld - (custom-id-abc-123)',
    ];
  }

}
