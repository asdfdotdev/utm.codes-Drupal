<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\utm_dot_codes\Traits\MarketingLinkTestTrait;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test marketing link list filter form.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkFormTest extends KernelTestBase {

  use MarketingLinkTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'link',
    'taxonomy',
    'language',
    'utm_dot_codes',
    'utm_dot_codes_link_shortener_test',
    'utm_dot_codes_social_test',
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
    $this->installConfig(['language']);
    $this->installConfig(['utm_dot_codes']);
  }

  /**
   * Create a marketing link entity form for testing.
   *
   * @param \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink
   *   The marketing link entity.
   * @param $type
   *   The type of form object to create, i.e. default, add, edit.
   *
   * @return \Drupal\Core\Entity\EntityFormInterface
   *   The form.
   */
  private function createMarketingLinkFormObject(MarketingLink $marketingLink, $type = 'default'): EntityFormInterface {
    $formObject = $this->container->get('entity_type.manager')->getFormObject('utm_dot_codes_marketing_link', $type);
    $formObject->setEntity($marketingLink);

    return $formObject;
  }

  /**
   * Test default, add, and edit form ids.
   */
  public function testFormIds() {
    $marketingLinkStub = $this->createMarketingLinkStub();
    $this->assertTrue($marketingLinkStub->isNew());
    $this->assertNull($marketingLinkStub->id());

    $formDefault = $this->createMarketingLinkFormObject($marketingLinkStub, 'default');
    $this->assertEquals('utm_dot_codes_marketing_link_form', $formDefault->getFormId());

    $formAdd = $this->createMarketingLinkFormObject($marketingLinkStub, 'add');
    $this->assertEquals('utm_dot_codes_marketing_link_add_form', $formAdd->getFormId());

    $formEdit = $this->createMarketingLinkFormObject($marketingLinkStub, 'edit');
    $this->assertEquals('utm_dot_codes_marketing_link_edit_form', $formEdit->getFormId());
  }

  /**
   * Test filter form inputs without shortener or social settings.
   */
  public function testFormInputsNoSettings() {
    $marketingLinkStub = $this->createMarketingLinkStub();
    $form = $this->createMarketingLinkFormObject($marketingLinkStub, 'edit');

    $formState = new FormState();
    $formState->setFormObject($form);

    $formId = $form->getFormId();
    $formArray = $this->container->get('form_builder')
      ->retrieveForm($formId, $formState);

    $this->assertArrayNotHasKey('batch_social', $formArray);
    $this->assertArrayNotHasKey('shorten_link', $formArray);
    $this->assertEquals('utm_dot_codes_marketing_link_edit_form', $formArray['#form_id']);
    $this->assertEquals('Add Marketing Link', (string) $formArray['#title']);
    $this->assertEquals('utm_dot_codes_url_check', $formArray['utm_link']['widget'][0]['#type']);
    $this->assertEquals('textfield', $formArray['utm_source']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_medium']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_campaign']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_term']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_content']['widget'][0]['value']['#type']);
    $this->assertEquals('url', $formArray['shorturl']['widget'][0]['value']['#type']);
    $this->assertEquals('textarea', $formArray['notes']['widget'][0]['value']['#type']);
    $this->assertEquals('entity_autocomplete', $formArray['meta']['terms']['labels']['widget'][0]['target_id']['#type']);
  }

  /**
   * Test filter form inputs with shortener or social settings.
   */
  public function testFormInputsWithSettings() {
    $this->config('utm_dot_codes.settings')
      ->set('shortener.service', 'utm_dot_codes_link_shorten_myshortener')
      ->set('social', [
        'discord' => 'discord',
        'facebook' => '0',
        'facebook-messenger' => '0',
        'github' => 'github',
        'instagram' => '0',
        'linkedin' => 'linkedin',
        'reddit' => 'reddit',
        'snapchat' => '0',
        'telegram' => '0',
        'tiktok' => '0',
        'wechat' => '0',
        'weibo' => '0',
        'whatsapp' => '0',
        'x-twitter' => '0',
        'youtube' => '0',
      ])
      ->save();

    $marketingLinkStub = $this->createMarketingLinkStub();
    $form = $this->createMarketingLinkFormObject($marketingLinkStub, 'edit');

    $formState = new FormState();
    $formState->setFormObject($form);

    $formId = $form->getFormId();
    $formArray = $this->container->get('form_builder')
      ->retrieveForm($formId, $formState);

    $this->assertEquals('utm_dot_codes_marketing_link_edit_form', $formArray['#form_id']);
    $this->assertEquals('Add Marketing Link', (string) $formArray['#title']);
    $this->assertEquals('checkbox', $formArray['shorten_link']['#type']);
    $this->assertEquals('checkbox', $formArray['batch_social']['#type']);
    $this->assertEquals('utm_dot_codes_url_check', $formArray['utm_link']['widget'][0]['#type']);
    $this->assertEquals('textfield', $formArray['utm_source']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_medium']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_campaign']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_term']['widget'][0]['value']['#type']);
    $this->assertEquals('textfield', $formArray['utm_content']['widget'][0]['value']['#type']);
    $this->assertEquals('url', $formArray['shorturl']['widget'][0]['value']['#type']);
    $this->assertEquals('textarea', $formArray['notes']['widget'][0]['value']['#type']);
    $this->assertEquals('entity_autocomplete', $formArray['meta']['terms']['labels']['widget'][0]['target_id']['#type']);
  }

  /**
   * Test form submission.
   */
  public function testFormSubmit() {
    // Setup config to ensure optional checkboxes are enabled in entity form.
    $this->config('utm_dot_codes.settings')
      ->set('shortener.service', 'utm_dot_codes_link_shorten_myshortener')
      ->set('social', [
        'discord' => '0',
        'facebook' => '0',
        'facebook-messenger' => '0',
        'github' => 'github',
        'instagram' => '0',
        'linkedin' => 'linkedin',
        'reddit' => 'reddit',
        'snapchat' => '0',
        'telegram' => '0',
        'tiktok' => '0',
        'wechat' => '0',
        'weibo' => '0',
        'whatsapp' => '0',
        'x-twitter' => '0',
        'youtube' => '0',
      ])
      ->save();

    // Create marketing link entity stub and form object.
    $marketingLinkStub = $this->createMarketingLinkStub();
    $form = $this->createMarketingLinkFormObject($marketingLinkStub, 'default');
    $formId = $form->getFormId();

    // Create form values for test marketing link entity.
    $formValues = [
      'batch_social' => 0,
      'shorten_link' => 1,
      'label' => [
        ['value' => 'saving-link-should-update-this'],
      ],
      'utm_link' => [
        'url_check' => ['uri' => 'https://utm.codes/xyz'],
      ],
      'utm_source' => [
        ['value' => 'test-source'],
      ],
      'utm_medium' => [
        ['value' => 'test-medium'],
      ],
      'utm_campaign' => [
        ['value' => 'test-campaign'],
      ],
      'utm_term' => [
        ['value' => 'test-term'],
      ],
      'utm_content' => [
        ['value' => 'test-content'],
      ],
      'notes' => [
        ['value' => 'Lorem ipsum dolor sit amet, consectetuer adipiscing elit.'],
      ],
    ];

    // Add: Create form state and set form object, user input, values, and programmed using form object and values array.
    $formState = new FormState();
    $formState->setFormObject($form);
    $formState->setUserInput($formValues);
    $formState->setValues($formValues);
    $formState->setProgrammed();

    // Add: Get form builder form the container to retrieve form render array, validate and submit the form.
    $formArray = $this->container->get('form_builder')->retrieveForm($formId, $formState);
    $form->validateForm($formArray, $formState);
    $form->submitForm($formArray, $formState);

    // Add: Retrieve the entity and validate.
    $savedMarketingLink = $form->getEntity();
    $violations = $savedMarketingLink->validate();
    $this->assertCount(0, $violations, 'Validation failed: ' . (string) $violations);

    // Add: Save the form, update form state.
    $form->save($formArray, $formState);
    $formState->setExecuted();

    // Add: Confirm no validation errors are present in form state.
    $errors = $formState->getErrors();
    $this->assertEmpty($errors, 'Validation errors found: ' . print_r($errors, TRUE));

    // Add: Validate results.
    $this->assertEquals('Add Marketing Link', (string) $formArray['#title']);
    $this->assertFalse($savedMarketingLink->isNew());
    $this->assertNotNull($savedMarketingLink->id());
    $this->assertEquals(
      'https://utm.codes/xyz?utm_source=test-source&utm_medium=test-medium&utm_campaign=test-campaign&utm_term=test-term&utm_content=test-content',
      $savedMarketingLink->get('label')->value,
    );
    $this->assertEquals('https://utm.codes/xyz', $savedMarketingLink->get('utm_link')->uri);
    $this->assertEquals('test-source', $savedMarketingLink->get('utm_source')->value);
    $this->assertEquals('test-medium', $savedMarketingLink->get('utm_medium')->value);
    $this->assertEquals('test-campaign', $savedMarketingLink->get('utm_campaign')->value);
    $this->assertEquals('test-term', $savedMarketingLink->get('utm_term')->value);
    $this->assertEquals('test-content', $savedMarketingLink->get('utm_content')->value);
    $this->assertEquals('Lorem ipsum dolor sit amet, consectetuer adipiscing elit.', $savedMarketingLink->get('notes')->value,);
    $this->assertEquals('https://short.tld/abc123', $savedMarketingLink->get('shorturl')->value);
    $this->assertEquals([
      'batch_social' => FALSE,
      'shorten_link' => TRUE,
    ], $savedMarketingLink->getSaveOptions());

    // Update: Edit the link and validate changes.
    $formValues['shorten_link'] = 0;
    $formValues['utm_link'] = [
      'url_check' => ['uri' => 'https://utm.codes/abc'],
    ];

    // Update: Apply changed form state.
    $formState->setUserInput($formValues);
    $formState->setValues($formValues);

    // Update: Get form builder form the container to retrieve form render array, validate and submit the form.
    $formArray = $this->container->get('form_builder')->retrieveForm($formId, $formState);
    $form->validateForm($formArray, $formState);
    $form->submitForm($formArray, $formState);

    // Update: Retrieve the entity and validate.
    $savedMarketingLink = $form->getEntity();
    $violations = $savedMarketingLink->validate();
    $this->assertCount(0, $violations, 'Validation failed: ' . (string) $violations);

    // Update: Save the form, update form state.
    $form->save($formArray, $formState);
    $formState->setExecuted();

    // Update: Confirm no validation errors are present in form state.
    $errors = $formState->getErrors();
    $this->assertEmpty($errors, 'Validation errors found: ' . print_r($errors, TRUE));

    // Update: Validate results.
    $this->assertEquals('Edit Marketing Link', (string) $formArray['#title']);
    $this->assertFalse($savedMarketingLink->isNew());
    $this->assertNotNull($savedMarketingLink->id());
    $this->assertEquals(
      'https://utm.codes/abc?utm_source=test-source&utm_medium=test-medium&utm_campaign=test-campaign&utm_term=test-term&utm_content=test-content',
      $savedMarketingLink->get('label')->value,
    );
    $this->assertEquals('https://utm.codes/abc', $savedMarketingLink->get('utm_link')->uri);
    $this->assertEquals([
      'batch_social' => FALSE,
      'shorten_link' => FALSE,
    ], $savedMarketingLink->getSaveOptions());
  }

}
