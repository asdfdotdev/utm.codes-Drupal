<?php

declare(strict_types=1);

namespace Drupal\utm_dot_codes;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\utm_dot_codes\Form\MarketingLinkFilterForm;
use Drupal\Component\Utility\Unicode;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * List controller for the marketing link entity type.
 */
final class MarketingLinkListBuilder extends EntityListBuilder {

  /**
   * The number of entities to display per page.
   *
   * @var int
   */
  protected $limit = 25;

  /**
   * The config.
   */
  protected ConfigFactoryInterface $configFactoryInterface;

  /**
   * The request.
   */
  protected RequestStack $requestStack;

  /**
   * The form builder.
   */
  protected FormBuilderInterface $formBuilder;

  /**
   * Constructs a new MarketingLinkListBuilder object.
   *
   * @param \Drupal\Core\Entity\EntityTypeInterface $entity_type
   *   The entity type definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager_interface
   *   The entity type manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack.
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder.
   */
  public function __construct(
    EntityTypeInterface $entity_type,
    EntityTypeManagerInterface $entity_type_manager_interface,
    protected ConfigFactoryInterface $config_factory,
    protected RequestStack $request_stack,
    protected FormBuilderInterface $form_builder,
  ) {
    $entityStorage = $entity_type_manager_interface->getStorage($entity_type->id());
    parent::__construct($entity_type, $entityStorage);
    $this->configFactoryInterface = $config_factory;
    $this->requestStack = $request_stack;
    $this->formBuilder = $form_builder;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function createInstance(ContainerInterface $container, EntityTypeInterface $entity_type) {
    return new static(
      $entity_type,
      $container->get('entity_type.manager'),
      $container->get('config.factory'),
      $container->get('request_stack'),
      $container->get('form_builder'),
    );
  }

  /**
   * Retrieve congif value from utm_dot_codes config.
   *
   * @param string $key
   *   Key of config value to retrieve.
   *
   * @return array|mixed|null
   *   The config value.
   */
  protected function config(string $key) {
    return $this->configFactoryInterface->get('utm_dot_codes.settings')->get($key);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function buildHeader(): array {
    $header['label'] = $this->t('Link');
    $header['source'] = $this->t('Source');
    $header['medium'] = $this->t('Medium');
    $header['campaign'] = $this->t('Campaign');
    $header['term'] = $this->t('Term');
    $header['content'] = $this->t('Content');

    if ($this->config('notes.preview')) {
      $header['notes'] = [
        'data' => $this->t('Notes'),
        'style' => 'min-width:200px;',
      ];
    }

    $header['copy'] = [
      'data' => $this->t('Copy Links'),
      'style' => 'min-width:200px;',
    ];
    $header['labels'] = $this->t('Link Labels');

    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\utm_dot_codes\Entity\MarketingLink $entity */
    $parsedLabel = parse_url($entity->label());
    $displayLabel = sprintf('%s://%s%s', $parsedLabel['scheme'], $parsedLabel['host'], $parsedLabel['path'] ?? '');
    $row['label']['data'] = [
      '#type' => 'link',
      '#title' => $displayLabel,
      '#url' => Url::fromUri($displayLabel),
      '#options' => [
        'attributes' => [
          'target' => '_blank',
          'rel' => 'noopener noreferrer',
        ],
      ],
    ];
    $row['source'] = $entity->get('utm_source')->value;
    $row['medium'] = $entity->get('utm_medium')->value;
    $row['campaign'] = $entity->get('utm_campaign')->value;
    $row['term'] = $entity->get('utm_term')->value;
    $row['content'] = $entity->get('utm_content')->value;

    if ($this->config('notes.preview')) {
      $notes = $entity->get('notes')->value;

      if ($this->config('notes.truncate') > 0) {
        $notes = Unicode::truncate(
          (string) $entity->get('notes')->value,
          (int) $this->config('notes.truncate'),
          TRUE,
          TRUE,
          1
        );
      }

      $row['notes'] = $notes;
    }

    $row['copy']['data']['full'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full'),
      '#value' => $entity->label(),
      '#attributes' => [
        'readonly' => 'readonly',
        'size' => 20,
        'class' => ['utm-dot-codes-link-copy'],
      ],
    ];

    if ((string) $entity->get('shorturl')->value !== '') {
      $row['copy']['data']['shorturl'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Short'),
        '#value' => $entity->get('shorturl')->value,
        '#attributes' => [
          'readonly' => 'readonly',
          'size' => 20,
          'class' => ['utm-dot-codes-link-copy'],
        ],
      ];
    }

    if ($entity->hasField('labels') && !$entity->get('labels')->isEmpty()) {
      $labelLinks = [];
      foreach ($entity->get('labels')->referencedEntities() as $term) {
        $labelLinks[$term->label()] = Link::fromTextAndUrl(
          $term->label(),
          Url::fromRoute(
            'entity.utm_dot_codes_marketing_link.collection',
            [],
            ['query' => ['label' => $term->id()]]
          )
        )->toString();
      }

      ksort($labelLinks);

      $row['labels']['data'] = [
        '#markup' => implode(', ', $labelLinks),
      ];
    }
    else {
      $row['labels']['data'] = '';
    }

    return $row + parent::buildRow($entity);
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function render() {
    $build['#cache']['contexts'][] = 'url.query_args:tag';
    $build['#attached']['library'][] = 'utm_dot_codes/list-marketing-links';
    $build['filter_form'] = $this->formBuilder->getForm(MarketingLinkFilterForm::class);
    $build['table'] = parent::render();
    $build['table']['table']['#empty'] = $this->t(
      'No @label available. Try different filter settings or add new.',
      ['@label' => $this->entityType->getPluralLabel()],
    );
    return $build;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  protected function getEntityIds() {
    $query = $this->getStorage()->getQuery()->accessCheck(TRUE);
    $request = $this->requestStack->getCurrentRequest();

    if ($search = $request->query->get('search')) {
      $query->condition('label', $search, 'CONTAINS');
    }

    $filter_params = [
      [
        'field_name' => 'utm_source',
        'query_name' => 'source',
      ],
      [
        'field_name' => 'utm_medium',
        'query_name' => 'medium',
      ],
      [
        'field_name' => 'utm_campaign',
        'query_name' => 'name',
      ],
      [
        'field_name' => 'utm_term',
        'query_name' => 'term',
      ],
      [
        'field_name' => 'utm_content',
        'query_name' => 'content',
      ],
    ];

    foreach ($filter_params as $filter_param) {
      if ($value = $request->query->get($filter_param['query_name'])) {
        $query->condition($filter_param['field_name'], $value);
      }
    }

    if ($label_id = $request->query->get('label')) {
      $query->condition('labels', $label_id);
    }

    $query->sort('created', 'DESC');

    $query->pager($this->limit);
    return $query->execute();
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getOperations(EntityInterface $entity, ?CacheableMetadata $cacheability = NULL) {
    $operations = parent::getOperations($entity, $cacheability);
    unset($operations['view']);

    return $operations;
  }

}
