<?php

namespace Drupal\Tests\utm_dot_codes\Traits;

use Drupal\taxonomy\Entity\Term;
use Drupal\utm_dot_codes\Entity\MarketingLink;

/**
 * Provides helper methods for using marketing links in tests.
 */
trait MarketingLinkTestTrait {

  /**
   * Create a marketing link stub for testing.
   *
   * @return \Drupal\utm_dot_codes\Entity\MarketingLink
   *   The marketing link stub.
   */
  public function createMarketingLinkStub(): MarketingLink {
    $entityStorage = $this->container->get('entity_type.manager')->getStorage('utm_dot_codes_marketing_link');
    $marketingLink = $entityStorage->create([
      'type' => 'utm_dot_codes_marketing_link',
      'langcode' => 'en',
    ]);

    return $marketingLink;
  }

  /**
   * Create a marketing link for testing.
   *
   * @return \Drupal\utm_dot_codes\Entity\MarketingLink
   *   The marketing link.
   */
  public function createMarketingLink(
    $link = 'https://test.tld',
    $source = 'test-source',
    $medium = 'test-medium',
    $campaign = 'test-campaign',
    $term = 'test-term',
    $content = 'test-content',
    $shorturl = 'https://shrt.tld/asdf',
    $notes = 'Lorem ipsum dolor sit amet, consectetuer adipiscing elit. Aenean commodo ligula eget dolor.',
    $hasLabel = TRUE,
    $labelName = 'Test Label',
  ): MarketingLink {

    if ($hasLabel) {
      $label = $this->createTestLabel($labelName);
    }

    $marketingLink = MarketingLink::create([
      'utm_link' => $link,
      'utm_source' => $source,
      'utm_medium' => $medium,
      'utm_campaign' => $campaign,
      'utm_term' => $term,
      'utm_content' => $content,
      'shorturl' => $shorturl,
      'notes' => $notes,
      'labels' => $hasLabel ? [$label->id()] : [],
    ]);
    $marketingLink->save();

    return $marketingLink;
  }

  /**
   * Create a label for testing.
   *
   * @return \Drupal\taxonomy\Entity\Term
   *   The test term.
   */
  public function createTestLabel($name) {
    $label = Term::create([
      'vid' => 'utm_dot_codes_label',
      'name' => $name,
      'langcode' => 'en',
    ]);
    $label->save();

    return $label;
  }

}
