<?php

namespace Drupal\utm_dot_codes\Hook;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hooks for utm_dot_codes.
 */
class HelpHooks {

  use StringTranslationTrait;

  /**
   * Constructs a HelpHooks object.
   */
  public function __construct(
    protected ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help($route_name, RouteMatchInterface $routeMatch) {
    if ($route_name === 'help.page.utm_dot_codes') {
      $moduleInfo = $this->moduleExtensionList->getExtensionInfo('utm_dot_codes');
      $version = $moduleInfo['version'] ?? 'unkown';
      $output = '';
      $output .= '<h2>' . $this->t('About utm.codes @version', ['@version' => $version]) . '</h2>';
      $output .= '<p>' . $moduleInfo['description'] . '</p>';
      $output .= '<h3>' . $this->t('Helpful Links') . '</h3>';
      $output .= '<ul>';
      $output .= '<li><a href="https://github.com/asdfdotdev/utm.codes-Drupal" target="_blank" rel="noreferrer noopener">' . $this->t('GitHub Repository') . '</a></li>';
      $output .= '<li><a href="https://github.com/asdfdotdev/utm.codes-Drupal/wiki" target="_blank" rel="noreferrer noopener">' . $this->t('Documentation') . '</a></li>';
      $output .= '<li><a href="https://utm.codes" target="_blank" rel="noreferrer noopener">' . $this->t('Website') . '</a></li>';
      $output .= '<li><a href="https://asdf.dev" target="_blank" rel="noreferrer noopener">asdf.dev</a></li>';
      $output .= '</ul>';
      return $output;
    }
    return NULL;
  }

}
