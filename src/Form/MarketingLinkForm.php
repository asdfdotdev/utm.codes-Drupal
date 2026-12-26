<?php

declare(strict_types=1);

namespace Drupal\utm_dot_codes\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form controller for the marketing link entity edit forms.
 */
final class MarketingLinkForm extends ContentEntityForm {

  /**
   * Constructs an entity form for the Marketing Link object.
   *
   * @param \Drupal\Core\Entity\EntityRepositoryInterface $entityRepository
   *   The entity repository service.
   * @param \Drupal\Core\Entity\EntityTypeBundleInfoInterface $entityTypeBundleInfo
   *   The entity type bundle info service.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   */
  public function __construct(
    EntityRepositoryInterface $entityRepository,
    EntityTypeBundleInfoInterface $entityTypeBundleInfo,
    TimeInterface $time,
    ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct($entityRepository, $entityTypeBundleInfo, $time);
    $this->configFactory = $configFactory;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('entity.repository'),
      $container->get('entity_type.bundle.info'),
      $container->get('datetime.time'),
      $container->get('config.factory'),
    );
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getFormDisplay(FormStateInterface $form_state) {
    $entityFormDisplay = parent::getFormDisplay($form_state);
    $entityFormDisplay->setThirdPartySetting('utm_dot_codes', 'form_template', 'utm_dot_codes_marketing_link_form');
    return $entityFormDisplay;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    $immutableConfig = $this->configFactory->get('utm_dot_codes.settings');
    $socialActive = array_filter($immutableConfig->get('social') ?? [], fn($value, $key) => $key === $value, ARRAY_FILTER_USE_BOTH);
    $socialCount = count($socialActive);

    $form['#attached']['library'][] = 'utm_dot_codes/form-marketing-link';
    $form['#attached']['library'][] = 'utm_dot_codes/font-awesome';
    $form['#title'] = ($this->entity->isNew())
      ? $this->t('Add Marketing Link')
      : $this->t('Edit Marketing Link');

    $form['label']['#access'] = FALSE;

    if (!$this->entity->isNew()) {
      $form['complete_link'] = [
        '#type' => 'markup',
        '#markup' => sprintf('<a href="%1$s">%1$s</a>', $this->entity->label()),
        '#weight' => -110,
      ];
      $form['utm_source']['widget'][0]['value']['#required'] = TRUE;
    }
    elseif (!$socialCount > 0) {
      $form['utm_source']['widget'][0]['value']['#required'] = TRUE;
    }
    else {
      $form['batch_social'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Create Social Links in Batch'),
        '#default_value' => FALSE,
        '#weight' => -110,
      ];

      $form['utm_source']['#states'] = [
        'visible' => [
          ':input[name="batch_social"]' => ['checked' => FALSE],
        ],
      ];

      $form['utm_source']['widget'][0]['value']['#states'] = [
        'required' => [
          ':input[name="batch_social"]' => ['checked' => FALSE],
        ],
      ];

      $form['utm_medium']['#states'] = [
        'visible' => [
          ':input[name="batch_social"]' => ['checked' => FALSE],
        ],
      ];

      $form['utm_social_container'] = [
        '#type' => 'container',
        '#attributes' => [
          'id' => 'utm-social-container',
          'style' => 'display: none;',
        ],
        '#states' => [
          'visible' => [
            ':input[name="batch_social"]' => ['checked' => TRUE],
          ],
        ],
        '#weight' => -9,
      ];

      $form['utm_social_container']['source'] = [
        '#type' => 'item',
        '#title' => $this->t('Campaign Source'),
        '#markup' => $this->t(
          'Individual links will be created with unique source for <a href=":config_link" target="_blank" tabindex="-1">@count active networks</a>.',
          [
            ':config_link' => Url::fromRoute('entity.utm_dot_codes_marketing_link.settings')->toString(),
            '@count' => $socialCount,
          ],
        ),
      ];

      $form['utm_social_container']['medium'] = [
        '#type' => 'item',
        '#title' => $this->t('Campaign Medium'),
        '#markup' => $this->t('social'),
      ];
    }

    if ((string) $immutableConfig->get('shortener.service') !== '') {
      $form['shorten_link'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Shorten Completed Link When Saving'),
        '#default_value' => FALSE,
        '#weight' => -100,
      ];
    }

    $form['notes']['#attributes']['class'][] = 'utm-dot-codes-size-to-content';

    $form['meta'] = [
      '#type' => 'container',
      '#weight' => 98,
      '#attributes' => [
        'class' => ['entity-meta', 'something-else'],
      ],
    ];

    $form['meta']['terms'] = [
      '#type' => 'details',
      '#title' => $this->t('Link Labels'),
      '#group' => 'meta',
      '#weight' => 10,
      '#accordion_group' => 'meta',
      '#attributes' => [
        'class' => ['utm_dot-codes-meta__header'],
      ],
    ];

    $form['advanced'] = [
      '#type' => 'container',
      '#weight' => 99,
      '#attributes' => [
        'class' => ['entity-meta', 'something-else'],
      ],
    ];

    $form['advanced']['author'] = [
      '#type' => 'details',
      '#title' => $this->t('Authoring information'),
      '#group' => 'advanced',
      '#weight' => 10,
      '#accordion_group' => 'advanced',
      '#attributes' => [
        'class' => ['utm_dot-codes-meta__header'],
      ],
      '#summary_callback' => 'node_theme_summary_authoring',
    ];

    if (isset($form['labels'])) {
      $form['meta']['terms']['labels'] = $form['labels'];
      unset($form['meta']['terms']['labels']['#tabledrag']);
      unset($form['labels']);
    }

    if (isset($form['uid'])) {
      $form['advanced']['author']['uid'] = $form['uid'];
      unset($form['form_display_customizations']['uid']);
      unset($form['uid']);
    }

    if (isset($form['created'])) {
      $form['advanced']['author']['created'] = $form['created'];
      unset($form['created']);
    }

    if (isset($form['status'])) {
      $form['advanced']['status'] = $form['status'];
      $form['advanced']['status']['#weight'] = -10;
      unset($form['status']);
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $this->saveFormOptions($form, $form_state);
    return parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function save(array $form, FormStateInterface $form_state): int {
    $this->saveFormOptions($form, $form_state);
    $result = parent::save($form, $form_state);

    $message_args = ['%label' => $this->entity->toLink()->toString()];
    $logger_args = [
      '%label' => $this->entity->label(),
      'link' => $this->entity->toLink($this->t('View'))->toString(),
    ];

    switch ($result) {
      case SAVED_NEW:
        $this->messenger()->addStatus($this->t('New marketing link %label has been created.', $message_args));
        $this->logger('utm_dot_codes')->notice('New marketing link %label has been created.', $logger_args);
        break;

      case SAVED_UPDATED:
        $this->messenger()->addStatus($this->t('The marketing link %label has been updated.', $message_args));
        $this->logger('utm_dot_codes')->notice('The marketing link %label has been updated.', $logger_args);
        break;

      default:
        throw new \LogicException('Could not save marketing link  entity.');
    }

    $form_state->setRedirect('entity.utm_dot_codes_marketing_link.collection');

    return $result;
  }

  /**
   * Set saveOptions from form values for validation and saving.
   *
   * @param array $form
   *   An associative array containing the initial structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the complete form.
   */
  protected function saveFormOptions(array &$form, FormStateInterface $form_state): void {
    if (method_exists($this->entity, 'setSaveOptions')) {
      $this->entity->setSaveOptions([
        'batch_social' => (bool) $form_state->getValue('batch_social'),
        'shorten_link' => (bool) $form_state->getValue('shorten_link'),
      ]);
    }
  }

}
