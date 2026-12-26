<?php

namespace Drupal\utm_dot_codes\Plugin;

use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;

/**
 * Defines an interface for Link Shortener plugins.
 */
interface LinkShortenerInterface {

  /**
   * Get the link shortener id.
   *
   * @return string
   *   Id of the link shortener service.
   */
  public function getId(): string;

  /**
   * Get the link shortener label.
   *
   * @return string
   *   Label of the link shortener service.
   */
  public function getLabel(): string;

  /**
   * Get the link shortener description.
   *
   * @return string
   *   Description of the link shortener service.
   */
  public function getDescription(): string;

  /**
   * Retrieve the features supported by this plugin.
   *
   * @return array
   *   Array of supported features.
   */
  public function getFeatures(): array;

  /**
   * Retrieve api url for the plugin.
   *
   * @return string
   *   The api url for the plugin.
   */
  public function getApiUrl(): string;

  /**
   * Retrieve the api endpoint for a supported feature.
   *
   * @param \Drupal\utm_dot_codes\Enum\LinkShortenerFeature $linkShortenerFeature
   *   A supported feature.
   *
   * @return string
   *   The api endpoint path for the feature.
   */
  public function getApiEndpoint(LinkShortenerFeature $linkShortenerFeature): string;

  /**
   * Retrieve active api key value from the key module.
   *
   * @return string
   *   The API key.
   */
  public function getApiKey(): string;

  /**
   * Make request to link shortener service to shorten a marketing link.
   *
   * This method should return the shortened URL as a string that
   * can be stored in in the Short URL field of our entity.
   *
   * @param string $url
   *   Marketing link url, with query string parameters.
   * @param \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink
   *   The Marketing Link object.
   *
   * @return string
   *   The shortened marketing link url.
   */
  public function getShortUrl(string $url, MarketingLink $marketingLink): string;

}
