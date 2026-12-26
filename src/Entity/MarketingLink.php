<?php

declare(strict_types=1);

namespace Drupal\utm_dot_codes\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\EntityChangedTrait;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\Form\DeleteMultipleForm;
use Drupal\Core\Entity\Routing\AdminHtmlRouteProvider;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\user\EntityOwnerTrait;
use Drupal\utm_dot_codes\Enum\ConstraintValidatorFieldLocation;
use Drupal\utm_dot_codes\Form\MarketingLinkForm;
use Drupal\utm_dot_codes\MarketingLinkAccessControlHandler;
use Drupal\utm_dot_codes\MarketingLinkInterface;
use Drupal\utm_dot_codes\MarketingLinkListBuilder;
use Drupal\views\EntityViewsData;

/**
 * Defines the marketing link entity class.
 */
#[ContentEntityType(
  id: 'utm_dot_codes_marketing_link',
  label: new TranslatableMarkup('Marketing Link'),
  label_collection: new TranslatableMarkup('Marketing Links'),
  label_singular: new TranslatableMarkup('marketing link'),
  label_plural: new TranslatableMarkup('marketing links'),
  entity_keys: [
    'id' => 'id',
    'label' => 'label',
    'owner' => 'uid',
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => MarketingLinkListBuilder::class,
    'views_data' => EntityViewsData::class,
    'access' => MarketingLinkAccessControlHandler::class,
    'form' => [
      'default' => MarketingLinkForm::class,
      'add' => MarketingLinkForm::class,
      'edit' => MarketingLinkForm::class,
      'delete' => ContentEntityDeleteForm::class,
      'delete-multiple-confirm' => DeleteMultipleForm::class,
    ],
    'route_provider' => [
      'html' => AdminHtmlRouteProvider::class,
    ],
  ],
  links: [
    'collection' => '/admin/content/marketing-link',
    'add-form' => '/admin/content/marketing-link/add',
    'canonical' => '/marketing-link/{utm_dot_codes_marketing_link}',
    'edit-form' => '/admin/content/marketing-link/{utm_dot_codes_marketing_link}/edit',
    'delete-form' => '/admin/content/marketing-link/{utm_dot_codes_marketing_link}/delete',
    'delete-multiple-form' => '/admin/content/marketing-link/delete-multiple',
  ],
  admin_permission: 'administer utm_dot_codes_marketing_link',
  base_table: 'utm_dot_codes_marketing_link',
  label_count: [
    'singular' => '@count marketing links',
    'plural' => '@count marketing links',
  ]
  // field_ui_base_route: 'entity.utm_dot_codes_marketing_link.settings',.
)]
class MarketingLink extends ContentEntityBase implements MarketingLinkInterface {

  use EntityChangedTrait;
  use EntityOwnerTrait;

  /**
   * Temporary settings used when saving.
   *
   * Values are constructed from form only fields, i.e. batch social and
   * link shortener, that are referenced during save but not retained in the
   * database.
   *
   * @var array
   */
  protected $saveOptions = [];

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function preSave(EntityStorageInterface $storage): void {
    parent::preSave($storage);
    $filters = $this->getConfigValue('filter');
    $filterableFields = [
      'utm_source',
      'utm_medium',
      'utm_campaign',
      'utm_term',
      'utm_content',
    ];

    if (!$this->getOwnerId()) {
      $this->setOwnerId(0);
    }

    foreach ($filterableFields as $filterableField) {
      if ($this->hasField($filterableField)) {
        $fieldValue = $this->get($filterableField)->value;

        if (!empty($fieldValue)) {
          \Drupal::moduleHandler()->alter('utm_dot_codes_param_value_pre_filter', $fieldValue, $this, $filterableField);

          if ($filters['alphanumeric'] ?? FALSE) {
            $fieldValue = preg_replace('/[^A-Za-z0-9\- ]/', '', (string) $fieldValue);
          }

          if ($filters['lowercase'] ?? FALSE) {
            $fieldValue = mb_strtolower((string) $fieldValue);
          }

          if ($filters['nospaces'] ?? FALSE) {
            $fieldValue = preg_replace('/\s+/', '-', (string) $fieldValue);
          }

          \Drupal::moduleHandler()->alter('utm_dot_codes_param_value_post_filter', $fieldValue, $this, $filterableField);

          $this->set($filterableField, $fieldValue);
        }
      }
    }

    if ($this->haveSaveOption('batch_social') === TRUE) {
      $this->set('utm_medium', 'social');
    }

    $this->set(
      'label',
      sprintf(
        '%s%s%s',
        $this->get('utm_link')->uri,
        str_contains((string) $this->get('utm_link')->uri, '?') ? '&' : '?',
        http_build_query(
          array_filter([
            'utm_source' => $this->get('utm_source')->value,
            'utm_medium' => $this->get('utm_medium')->value,
            'utm_campaign' => $this->get('utm_campaign')->value,
            'utm_term' => $this->get('utm_term')->value,
            'utm_content' => $this->get('utm_content')->value,
          ])
        )
      ),
    );

    if ($this->haveSaveOption('shorten_link') === TRUE) {
      $activeShortener = $this->getConfigValue('shortener.service');

      if ($activeShortener !== '') {
        $shortenerManager = \Drupal::service('plugin.manager.utm_dot_codes_link_shorten');
        $shortener = $shortenerManager->createInstance($activeShortener);

        $shortLink = $shortener->getShortUrl(
          $this->get('label')->value,
          $this,
        );

        if ($shortLink !== '') {
          $this->set('shorturl', $shortLink);
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function postSave(EntityStorageInterface $storage, $update = TRUE): void {
    parent::postSave($storage, $update);

    if (
      !$update
      && $this->haveSaveOption('disallow_batch') !== TRUE
      && $this->haveSaveOption('batch_social') === TRUE
    ) {
      $socialOptions = $this->getActiveSocialOptions();

      if (is_iterable($socialOptions)) {
        $this->set('utm_source', array_slice($socialOptions, 0, 1));
        $this->save();

        foreach (array_slice($socialOptions, 1) as $social) {
          $batchMarketingLink = $this->createDuplicate();
          $batchMarketingLink->set('utm_source', $social);
          $batchMarketingLink->set('utm_medium', 'social');
          $batchMarketingLink->setSaveOptions(
            array_merge(
              [
                'disallow_batch' => TRUE,
              ],
              $batchMarketingLink->getSaveOptions() ?? [],
            ),
          );

          $batchMarketingLink->save();
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type): array {
    $fields = parent::baseFieldDefinitions($entity_type);

    $fields['label'] = BaseFieldDefinition::create('string_long')
      ->setLabel(t('Label'))
      ->setRequired(TRUE)
      ->setDisplayOptions('form', [
        'type' => 'string_textarea',
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['utm_link'] = BaseFieldDefinition::create('link')
      ->setLabel(t('Link URL'))
      ->setRequired(TRUE)
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'utm_dot_codes_url_check',
        'weight' => -10,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['utm_source'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Campaign Source'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -9,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE)
      ->addConstraint('utm_dot_codes_conditional_required', [
        'parentFieldLocation' => ConstraintValidatorFieldLocation::SaveOptions,
        'parentField' => 'batch_social',
        'dependentField' => 'utm_source',
        'requiredValue' => FALSE,
        'requiredIfParentMissing' => TRUE,
      ]);

    $fields['utm_medium'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Campaign Medium'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -8,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['utm_campaign'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Campaign Name'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['utm_term'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Campaign Term'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['utm_content'] = BaseFieldDefinition::create('string')
      ->setLabel(t('Campaign Content'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['shorturl'] = BaseFieldDefinition::create('uri')
      ->setLabel(t('Short URL'))
      ->setSetting('max_length', 255)
      ->setDisplayOptions('form', [
        'type' => 'uri',
        'weight' => -5,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['notes'] = BaseFieldDefinition::create('string_long')
      ->setLabel(t('Notes'))
      ->setDisplayOptions('form', [
        'type' => 'string_textarea',
        'weight' => 0,
        'settings' => [
          'rows' => 5,
        ],
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['labels'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Link Labels'))
      ->setSetting('target_type', 'taxonomy_term')
      ->setSetting('handler', 'default:taxonomy_term')
      ->setSetting('handler_settings', [
        'target_bundles' => [
          'utm_dot_codes_label' => 'utm_dot_codes_label',
        ],
        'auto_create' => TRUE,
      ])
      ->setCardinality(FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED)
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'region' => 'sidebar',
        ],
        'weight' => 0,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['uid'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(t('Author'))
      ->setSetting('target_type', 'user')
      ->setDefaultValueCallback(self::class . '::getDefaultEntityOwner')
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'placeholder' => '',
          'region' => 'sidebar',
        ],
        'weight' => 15,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['created'] = BaseFieldDefinition::create('created')
      ->setLabel(t('Authored on'))
      ->setDescription(t('The time that the marketing link was created.'))
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => 60,
          'placeholder' => '',
          'region' => 'sidebar',
        ],
        'weight' => 15,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', FALSE);

    $fields['changed'] = BaseFieldDefinition::create('changed')
      ->setLabel(t('Changed'))
      ->setDescription(t('The time that the marketing link was last edited.'));

    return $fields;
  }

  /**
   * Get options to use when saving a marketing link.
   *
   * @return array
   *   Save settings array, empty if no settings are configured.
   */
  public function getSaveOptions(): array {
    return $this->saveOptions;
  }

  /**
   * Set options to use when saving a marketing link.
   *
   * @param array $options
   *   The settings.
   */
  public function setSaveOptions(array $options): void {
    $this->saveOptions = $options;
  }

  /**
   * Get a configuration value from utm_dot_codes module settings.
   *
   * @param string $key
   *   The configuration key to retrieve.
   *
   * @return mixed
   *   The configuration value, or NULL if the key does not exist.
   */
  protected function getConfigValue(string $key) {
    return \Drupal::config('utm_dot_codes.settings')->get($key);
  }

  /**
   * Get an array of the enabled social options from our module config.
   *
   * @return array
   *   The enabled social options.
   */
  protected function getActiveSocialOptions() {
    $socialOptions = array_filter($this->getConfigValue('social') ?? [], function ($value, $key) {
      return $key === $value;
    }, ARRAY_FILTER_USE_BOTH);

    return array_keys($socialOptions);
  }

  /**
   * Determine if a save option (flag) is configured for this marketing link.
   *
   * @param string $key
   *   Key of save option to check.
   *
   * @return bool
   *   TRUE if the save option is configured, otherwise FALSE.
   */
  protected function haveSaveOption(string $key): bool {
    $hasOption = FALSE;

    if (array_key_exists($key, $this->getSaveOptions())) {
      $hasOption = (bool) $this->getSaveOptions()[$key];
    }

    return $hasOption;
  }

}
