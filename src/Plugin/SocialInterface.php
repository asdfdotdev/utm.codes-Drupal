<?php

namespace Drupal\utm_dot_codes\Plugin;

/**
 * Defines an interface for Social Network plugins.
 */
interface SocialInterface {

  /**
   * Get the social id.
   *
   * @return string
   *   Id of the social platform/network.
   */
  public function getId(): string;

  /**
   * Get the social label.
   *
   * @return string
   *   Label for the social platform/network.
   */
  public function getLabel(): string;

  /**
   * Get social value for utm source parameter.
   *
   * @return string
   *   Value for use in constructing links, used in the utm source parameter.
   */
  public function getValue(): string;

  /**
   * Return Font Awesome classes for the social icon/logo.
   *
   * @see https://fontawesome.com/search?ic=free-collection
   *
   * @return string
   *   CSS class string to render FontAwesome icon for the social option.
   */
  public function getCssClass(): string;

}
