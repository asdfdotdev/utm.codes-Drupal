<?php

namespace Drupal\utm_dot_codes\Form;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactory;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Form for searching and filtering marketing links content.
 */
final class MarketingLinkFilterForm extends FormBase {

  use LoggerChannelTrait;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected Connection $database;

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * Constructs an EntityFilterForm object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, Connection $database, RequestStack $request_stack, LoggerChannelFactory $logger_factory) {
    $this->entityTypeManager = $entity_type_manager;
    $this->database = $database;
    $this->requestStack = $request_stack;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('database'),
      $container->get('request_stack'),
      $container->get('logger.factory'),
    );
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function buildForm(array $form, FormStateInterface $form_state) {
    $request = $this->requestStack->getCurrentRequest();

    $form['container'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['form--inline', 'clearfix']],
    ];

    $form['container']['search'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Search'),
      '#default_value' => $request->query->get('search'),
      '#attributes' => [
        'style' => 'max-width: 250px;',
      ],
    ];

    $filterParams = [
      [
        'title' => $this->t('Source'),
        'field_name' => 'utm_source',
        'query_name' => 'source',
      ],
      [
        'title' => $this->t('Medium'),
        'field_name' => 'utm_medium',
        'query_name' => 'medium',
      ],
      [
        'title' => $this->t('Campaign'),
        'field_name' => 'utm_campaign',
        'query_name' => 'name',
      ],
      [
        'title' => $this->t('Term'),
        'field_name' => 'utm_term',
        'query_name' => 'term',
      ],
      [
        'title' => $this->t('Content'),
        'field_name' => 'utm_content',
        'query_name' => 'content',
      ],
    ];

    foreach ($filterParams as $filterParam) {
      $options = $this->getFieldOptions($filterParam['field_name']);

      if (is_countable($options) && count($options) > 0) {
        $form['container'][$filterParam['query_name']] = [
          '#type' => 'select',
          '#title' => $filterParam['title'],
          '#options' => $options,
          '#default_value' => $request->query->get($filterParam['query_name'], ''),
          '#empty_option' => $this->t('- All -'),
          '#attributes' => [
            'style' => 'max-width: 175px;',
          ],
        ];
      }
    }

    try {
      $currentTag = $request->query->get('label');
      $options = ['' => $this->t('- All -')];

      $terms = $this->entityTypeManager
        ->getStorage('taxonomy_term')
        ->loadByProperties(['vid' => 'utm_dot_codes_label']);

      if (is_countable($terms) && count($terms) > 0) {
        foreach ($terms as $term) {
          $options[$term->id()] = $term->label();
        }

        $form['container']['label'] = [
          '#type' => 'select',
          '#title' => $this->t('Label'),
          '#options' => $options,
          '#default_value' => empty($currentTag) ? '' : $currentTag,
        ];
      }
    }
    catch (\Exception $exception) {
      $this->getLogger('utm_dot_codes')->error('Marketing Links filter form build failed: @error', [
        '@error' => $exception->getMessage(),
      ]);
    }

    $form['container']['actions'] = ['#type' => 'actions'];
    $form['container']['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Filter'),
    ];

    $form['container']['actions']['reset'] = [
      '#type' => 'link',
      '#title' => $this->t('Reset'),
      '#url' => Url::fromRoute('<current>'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function getFormId() {
    return 'utm_dot_codes_marketing_link_filter_form';
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $filters = [
      'search' => trim((string) $form_state->getValue('search')),
      'source' => trim((string) $form_state->getValue('source')),
      'medium' => trim((string) $form_state->getValue('medium')),
      'name' => trim((string) $form_state->getValue('name')),
      'term' => trim((string) $form_state->getValue('term')),
      'content' => trim((string) $form_state->getValue('content')),
      'label' => trim((string) $form_state->getValue('label')),
    ];

    $query = array_filter($filters);

    $form_state->setRedirect('<current>', [], ['query' => $query]);
  }

  /**
   * Retrieve unique values for a marketing link field from the database.
   *
   * @param string $paramName
   *   Query String Parameter name.
   *
   * @return array
   *   An array of options for use in form select input.
   */
  private function getFieldOptions(string $paramName) {
    $options = [];

    try {
      $results = $this->database->select('utm_dot_codes_marketing_link', 'ml')
        ->fields('ml', [$paramName])
        ->condition($paramName, '', '<>')
        ->distinct()
        ->orderBy($paramName, 'ASC')
        ->execute()
        ->fetchCol();

      foreach ($results as $result) {
        $options[$result] = $result;
      }
    }
    catch (\Exception $exception) {
      $this->getLogger('utm_dot_codes')->error('Filter form options query failed: @error', [
        '@error' => $exception->getMessage(),
      ]);
    }

    return $options;
  }

}
