<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\utm_dot_codes\Traits\MarketingLinkTestTrait;
use Drupal\utm_dot_codes\Form\MarketingLinkFilterForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test marketing link list filter form.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkFilterFormTest extends KernelTestBase {

  use MarketingLinkTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'link',
    'taxonomy',
    'utm_dot_codes',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('utm_dot_codes_marketing_link');
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');

    $this->installConfig(['system']);
    $this->installConfig(['utm_dot_codes']);
  }

  /**
   * Create filter form for testing.
   *
   * @return \Drupal\utm_dot_codes\Form\MarketingLinkFilterForm
   *   The form.
   */
  private function createMarketingLinkFilterForm() {
    return new MarketingLinkFilterForm(
      $this->container->get('entity_type.manager'),
      $this->container->get('database'),
      $this->container->get('request_stack'),
      $this->container->get('logger.factory')
    );
  }

  /**
   * Test form id.
   */
  public function testFormId() {
    $form = $this->createMarketingLinkFilterForm();

    $this->assertEquals('utm_dot_codes_marketing_link_filter_form', $form->getFormId());
  }

  /**
   * Test filter form input options.
   */
  public function testFormInputs() {
    $this->createMarketingLink(source: 'custom-source', hasLabel: FALSE);
    $this->createMarketingLink(medium: 'custom-medium', labelName: 'Something');
    $this->createMarketingLink(term: 'custom-term', labelName: 'Something Else');

    $form = $this->createMarketingLinkFilterForm();
    $formState = new FormState();
    $formArray = $form->buildForm([], $formState);

    $this->assertEquals('textfield', $formArray['container']['search']['#type']);
    $this->assertEquals('select', $formArray['container']['source']['#type']);
    $this->assertEquals('select', $formArray['container']['medium']['#type']);
    $this->assertEquals('select', $formArray['container']['name']['#type']);
    $this->assertEquals('select', $formArray['container']['term']['#type']);
    $this->assertEquals('select', $formArray['container']['content']['#type']);
    $this->assertEquals('select', $formArray['container']['label']['#type']);
    $this->assertEquals('submit', $formArray['container']['actions']['submit']['#type']);
    $this->assertEquals('link', $formArray['container']['actions']['reset']['#type']);
    $this->assertEquals(
      ['custom-source' => 'custom-source', 'test-source' => 'test-source'],
      $formArray['container']['source']['#options'],
    );
    $this->assertEquals(
      ['custom-medium' => 'custom-medium', 'test-medium' => 'test-medium'],
      $formArray['container']['medium']['#options'],
    );
    $this->assertEquals(
      ['test-campaign' => 'test-campaign'],
      $formArray['container']['name']['#options'],
    );
    $this->assertEquals(
      ['custom-term' => 'custom-term', 'test-term' => 'test-term'],
      $formArray['container']['term']['#options'],
    );
    $this->assertEquals(
      ['test-content' => 'test-content'],
      $formArray['container']['content']['#options'],
    );

    $this->assertEquals('Something', $formArray['container']['label']['#options'][1]);
    $this->assertEquals('Something Else', $formArray['container']['label']['#options'][2]);
  }

  /**
   * Test filter form redirect query params.
   */
  public function testFormRedirect() {
    $formValues = [
      'search' => 'keyword',
      'source' => 'test-source',
      'medium' => 'test-medium',
      'name' => 'test-campaign',
      'term' => 'test-term',
      'content' => 'test-content',
      'label' => '2',
    ];
    $form = $this->createMarketingLinkFilterForm();
    $formState = new FormState();
    $formArray = $form->buildForm([], $formState);
    $formState->setValues($formValues);
    $form->submitForm($formArray, $formState);
    $redirect = $formState->getRedirect();
    $query = $redirect->getOption('query');

    $this->assertInstanceOf(Url::class, $redirect);
    $this->assertEquals('keyword', $query['search']);
    $this->assertEquals('test-source', $query['source']);
    $this->assertEquals('test-medium', $query['medium']);
    $this->assertEquals('test-campaign', $query['name']);
    $this->assertEquals('test-term', $query['term']);
    $this->assertEquals('test-content', $query['content']);
    $this->assertEquals('2', $query['label']);
  }

}
