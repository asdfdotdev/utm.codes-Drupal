<?php

namespace Drupal\utm_dot_codes\Plugin;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\PluginBase;
use Drupal\key\KeyRepositoryInterface;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;
use GuzzleHttp\ClientInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for Link Shortener plugins.
 */
abstract class LinkShortenerBase extends PluginBase implements LinkShortenerInterface, ContainerFactoryPluginInterface {

  use LoggerChannelTrait;

  /**
   * Constructs a LinkShortener plugin.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param array $plugin_definition
   *   The plugin implementation definition.
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   The HTTP client service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\key\KeyRepositoryInterface|null $keyRepository
   *   The key repository.
   */
  final public function __construct(
    array $configuration,
    string $plugin_id,
    array $plugin_definition,
    protected readonly ClientInterface $httpClient,
    protected readonly ConfigFactoryInterface $configFactory,
    protected readonly ModuleHandlerInterface $moduleHandler,
    protected readonly ?KeyRepositoryInterface $keyRepository = NULL,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $keyRepository = NULL;
    if ($container->get('module_handler')->moduleExists('key')) {
      $keyRepository = $container->get('key.repository');
    }

    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('http_client'),
      $container->get('config.factory'),
      $container->get('module_handler'),
      $keyRepository,
    );
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  abstract public function getShortUrl(string $url, MarketingLink $marketingLink): string;

  /**
   * Retreive custom domains supported by this plugin.
   *
   * The array returned by this method will be used to construct the
   * select list options within the config form. This method will only be
   * called when the user saves the config form with the update checkbox
   * checked within the config form.
   *
   * The active ID value will be stored in config (utm_dot_codes.settings)
   * and can be retrieved by your shortener in getShortUrl() when marketing
   * links are shortened by the user.
   *
   * This method should return an array of key value pairs where the array key
   * is the value your service API expects to be submitted with requests and
   * the array value is a user friendly representation for use in the config
   * form options. A default "no value" options should be included.
   *
   * For example:
   * @code
   * [
   *  '' => 'default.tld',
   *  'FIRST_API_ID_VALUE_FOR_REQUESTS' => 'mydomain.tld',
   *  'SECOND_API_ID_VALUE_FOR_REQUESTS' => 'otherdomain.tld',
   * ]
   *
   * @return array
   *   An array of custom domain options.
   */
  public function getCustomDomains(): array {
    return [];
  }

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
  public function getDescription(): string {
    return $this->pluginDefinition['description'];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getFeatures(): array {
    return $this->pluginDefinition['features'];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getApiUrl(): string {
    return $this->pluginDefinition['api_url'];
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getApiEndpoint(LinkShortenerFeature $linkShortenerFeature): string {
    if (in_array($linkShortenerFeature, $this->getFeatures())) {
      $endpoints = $this->pluginDefinition['endpoints'];
      return $endpoints[$linkShortenerFeature->value] ?? '';
    }

    return '';
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getApiKey(): string {
    $api_key = '';

    if ($this->moduleHandler->moduleExists('key')) {
      $activeKeyId = $this->configFactory->get('utm_dot_codes.settings')->get('shortener.api_key') ?? '';

      $key = $this->keyRepository->getKey($activeKeyId);
      if (!$key) {
        $this->getLogger('utm_dot_codes')->warning(
          'Configured key no longer available in repository. Key Id: (@key)',
          ['@key' => $activeKeyId]
        );
      }
      else {
        $api_key = $key->getKeyValue();
      }

    }
    else {
      $this->getLogger('utm_dot_codes')->warning(
        'Key module is unavailable. Please install key module to use keys with utm.codes.',
      );
    }

    return $api_key;
  }

}
