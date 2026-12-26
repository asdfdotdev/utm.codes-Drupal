<?php

namespace Drupal\utm_dot_codes\Plugin;

use Drupal\Core\Plugin\PluginBase;

/**
 * Base class for Social Network plugins.
 */
abstract class SocialBase extends PluginBase implements SocialInterface {

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getId(): string {
    return $this->pluginDefinition['id'];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getLabel(): string {
    return $this->pluginDefinition['label'];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getValue(): string {
    return $this->pluginDefinition['value'];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getCssClass(): string {
    return $this->pluginDefinition['css_class'];
  }

}
