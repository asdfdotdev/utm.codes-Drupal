<?php

declare(strict_types=1);

namespace Drupal\utm_dot_codes\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;
use Drupal\utm_dot_codes\Plugin\LinkShortenerManager;
use Drupal\utm_dot_codes\Plugin\SocialManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;

/**
 * Configuration form for utm.codes modules and marketing link entity type.
 */
final class MarketingLinkSettingsForm extends ConfigFormBase {

  use LoggerChannelTrait;

  /**
   * Utm.codes settings object name.
   */
  protected string $configName = 'utm_dot_codes.settings';

  /**
   * Constructs a new SettingsForm object.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    protected TypedConfigManagerInterface $typedConfigManager,
    protected SocialManager $socialManager,
    protected LinkShortenerManager $linkShortenerManager,
    protected ModuleHandlerInterface $moduleHandler,
  ) {
    parent::__construct($configFactory, $typedConfigManager);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('plugin.manager.utm_dot_codes_social'),
      $container->get('plugin.manager.utm_dot_codes_link_shorten'),
      $container->get('module_handler'),
    );
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  protected function getEditableConfigNames() {
    return [
      $this->configName,
    ];
  }

  /**
   * Get the form title.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The title of the form.
   */
  public function getFormTitle(): TranslatableMarkup {
    return $this->t('Marketing Link Settings');
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getFormId(): string {
    return 'utm_dot_codes_marketing_link_settings';
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config($this->configName);
    $keyModuleExists = $this->moduleHandler->moduleExists('key');

    $form['#attached']['library'][] = 'utm_dot_codes/font-awesome';
    $form['#attached']['library'][] = 'utm_dot_codes/form-config';

    $form['filter'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Link Format Options'),
      '#description' => sprintf(
        '%s <a href="https://github.com/asdfdotdev/utm.codes-Drupal/wiki/Link-Formats" target="_blank" rel="noreferrer noopener">%s</a>',
        $this->t('Adding your own custom formatting is easy with a hook.'),
        $this->t('Visit our documentation for examples and to find out more.'),
      ),
    ];

    $form['filter']['lowercase'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Force Lowercase'),
      '#description' => $this->t('All characters in utm parameters will be lowercase.'),
      '#default_value' => $config->get('filter.lowercase'),
    ];

    $form['filter']['alphanumeric'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Alphanumeric Only'),
      '#description' => $this->t('Remove all non alphanumeric characters in utm parameters.'),
      '#default_value' => $config->get('filter.alphanumeric'),
    ];

    $form['filter']['nospaces'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Remove Spaces'),
      '#description' => $this->t('Remove spaces in utm parameters.'),
      '#default_value' => $config->get('filter.nospaces'),
    ];

    $form['additional'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Additional Options'),
    ];

    $form['additional']['notes_preview'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Notes in Marketing Link List'),
      '#default_value' => $config->get('notes.preview'),
    ];

    $form['additional']['notes_preview_truncate'] = [
      '#type' => 'number',
      '#title' => $this->t('Notes Preview Length'),
      '#description' => $this->t('Maximum length, in characters, to display. Enter 0 to display full notes.'),
      '#default_value' => $config->get('notes.truncate') ?? 0,
      '#min' => 0,
      '#max' => 500,
      '#step' => 10,
      '#states' => [
        'visible' => [
          [':input[name="notes_preview"]' => ['checked' => TRUE]],
        ],
        'required' => [
          [':input[name="notes_preview"]' => ['checked' => TRUE]],
        ],
      ],
    ];

    $form['social'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Social Options'),
      '#description' => sprintf(
        '%s <a href="https://github.com/asdfdotdev/utm.codes-Drupal/wiki/Social-Networks" target="_blank" rel="noreferrer noopener">%s</a>',
        $this->t('Adding your own custom social options is easy with a plugin.'),
        $this->t('Visit our documentation for examples and to find out more.'),
      ),
    ];

    $form['social']['instructions'] = [
      '#type' => 'html_tag',
      '#tag' => 'p',
      '#value' => $this->t('Select services to include when batch creating social links.'),
    ];

    $form['social']['social_options'] = [
      '#type' => 'checkboxes',
      '#default_value' => $config->get('social') ?? [],
      '#options' => $this->getSocialOptions(),
    ];

    $form['shortener'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('URL Shortener'),
      '#description' => sprintf(
        '%s <a href="https://github.com/asdfdotdev/utm.codes-Drupal/wiki/Plugins" target="_blank" rel="noreferrer noopener">%s</a>',
        $this->t('Adding your own custom link shortener is easy with a plugin.'),
        $this->t('Visit our documentation for examples and to find out more.'),
      ),
    ];

    if (!$keyModuleExists) {
      $form['shortener']['no_key_module'] = [
        '#type' => 'markup',
        '#markup' => $this->t('Key module is required to manage API keys. Please install the key module and add a key to continue.'),
      ];
    }
    else {
      $form['shortener']['instructions'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('Configure api access to enable link shortening.'),
      ];
      $form['shortener']['service'] = [
        '#type' => 'select',
        '#title' => $this->t('Active Service'),
        '#options' => $this->getShortenerOptions(),
        '#default_value' => $config->get('shortener.service'),
        '#multiple' => FALSE,
        '#empty_option' => $this->t('- None -'),
      ];
      $form['shortener']['api_key'] = [
        '#type' => 'key_select',
        '#title' => $this->t('API Key'),
        '#default_value' => $config->get('shortener.api_key'),
        '#states' => [
          'required' => [
            ':input[name="service"]' => ['!value' => ''],
          ],
          'visible' => [
            ':input[name="service"]' => ['!value' => ''],
          ],
        ],
      ];

      $extraShortenerFields = $this->getShortenerCustomDomainInputs();

      if (is_countable($extraShortenerFields) && count($extraShortenerFields)) {
        $form['shortener'] = array_merge(
          $form['shortener'],
          $extraShortenerFields,
        );
      }
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $shorterDomainKey = sprintf('%s_domains', $form_state->getValue('service'));

    $this->config($this->configName)
      ->set('filter.lowercase', $form_state->getValue('lowercase'))
      ->set('filter.alphanumeric', $form_state->getValue('alphanumeric'))
      ->set('filter.nospaces', $form_state->getValue('nospaces'))
      ->set('notes.preview', $form_state->getValue('notes_preview'))
      ->set('notes.truncate', $form_state->getValue('notes_preview_truncate'))
      ->set('social', $form_state->getValue('social_options'))
      ->set('shortener.service', $form_state->getValue('service'))
      ->set('shortener.api_key', $form_state->getValue('api_key'))
      ->set('shortener.domain', (string) $form_state->getValue($shorterDomainKey))
      ->save();

    if ($form_state->getValue('shortener_domains_update')) {
      $this->updateShortenerCustomDomains();
    }

    parent::submitForm($form, $form_state);
  }

  /**
   * Create array of social options for configuration form input.
   *
   * @return array
   *   Combined list of all social options (from available plugins).
   */
  private function getSocialOptions() {
    $options = [];
    $socialOptions = $this->socialManager->getDefinitions();

    if (is_iterable($socialOptions) && count($socialOptions) > 0) {
      foreach ($socialOptions as $socialOption) {
        $options[$socialOption['value']] = sprintf(
          '<i class="%s"></i>%s',
          Html::escape($socialOption['css_class'] ?? 'fa-regular fa-message'),
          Html::escape($socialOption['label']),
        );
      }
    }

    ksort($options);

    return $options;
  }

  /**
   * Create array of social options for configuration form input.
   *
   * @return array
   *   Combined list of all social options (from available plugins).
   */
  private function getShortenerOptions() {
    $options = [];
    $shortenerPlugins = $this->linkShortenerManager->getDefinitions();

    if (is_iterable($shortenerPlugins) && count($shortenerPlugins) > 0) {
      foreach ($shortenerPlugins as $id => $definition) {

        if ($id !== '' && $definition['label'] !== '') {
          $options[$id] = $definition['label'];
        }
      }
    }

    asort($options);

    return $options;
  }

  /**
   * Build additional inputs for shortener services that support custom domains.
   *
   * These inputs will be merged into the primary config form at
   * $form['shortener'] to create additional shortener inputs.
   *
   * @return array
   *   Render array of additional form inputs.
   */
  private function getShortenerCustomDomainInputs() {
    $config = $this->config($this->configName);
    $activeService = $config->get('shortener.service');
    $shortenerForm = [];
    $updateCheckboxVisibleConditions = [];
    $shortenerPlugins = $this->linkShortenerManager->getDefinitions();

    if (is_countable($shortenerPlugins) && count($shortenerPlugins) > 0) {
      foreach ($shortenerPlugins as $id => $definition) {
        if (
          in_array(LinkShortenerFeature::Domains, $definition['features']) &&
          $id !== '' &&
          $definition['label'] !== ''
        ) {
          $options = ['update_required' => 'Update Required'];
          $defaultValue = '';

          if (
            $activeService === $id &&
            (is_countable($config->get('shortener.domain_options')) &&
            count($config->get('shortener.domain_options')) > 0)
          ) {
            $options = $config->get('shortener.domain_options');
            $defaultValue = $config->get('shortener.domain');
          }

          $shortenerForm[sprintf('%s_domains', $id)] = [
            '#type' => 'select',
            '#title' => $this->t('@service Domains', ['@service' => $definition['label']]),
            '#options' => $options,
            '#default_value' => $defaultValue,
            '#multiple' => FALSE,
            '#states' => [
              'visible' => [
                ':input[name="service"]' => ['value' => $id],
              ],
            ],
          ];

          $updateCheckboxVisibleConditions[] = [
            [':input[name="service"]' => ['value' => $id]],
          ];
        }
      }

      if ($updateCheckboxVisibleConditions !== []) {
        $shortenerForm['shortener_domains_update'] = [
          '#type' => 'checkbox',
          '#default_value' => FALSE,
          '#title' => $this->t('Update Domain Options.'),
          '#states' => [
            'visible' => [
              ['or', ...$updateCheckboxVisibleConditions],
            ],
          ],
        ];
      }
    }

    return $shortenerForm;
  }

  /**
   * Update cached domains for the configured shortener service.
   */
  private function updateShortenerCustomDomains(): void {
    $config = $this->config($this->configName);
    $activeService = $config->get('shortener.service');
    $shortener = $this->linkShortenerManager->createInstance($activeService);

    if (method_exists($shortener, 'getCustomDomains')) {
      $domains = [];

      foreach ($shortener->getCustomDomains() as $id => $domain) {
        $domains[Html::escape($id)] = Html::escape($domain);
      }

      if (count($domains) > 0) {
        $this->getLogger('utm_dot_codes')->info(
          'Custom domains config updated. Using link shortener @shortener, with @domain_count options available.',
          [
            '@shortener' => $shortener->getLabel(),
            '@domain_count' => count($domains),
          ]
        );

        $config
          ->set('shortener.domain_options', $domains)
          ->save();
      }
    }
  }

}
