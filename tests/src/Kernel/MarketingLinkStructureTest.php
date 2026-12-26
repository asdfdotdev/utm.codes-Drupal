<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests to validate the structure of Marketing Links entity.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkStructureTest extends KernelTestBase {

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
   * Test that required fields are required.
   */
  public function testRequiredMarketingLinkFields(): void {
    $marketingLink = MarketingLink::create([]);
    $marketingLink->save();

    $violations = $marketingLink->validate();

    $this->assertNotEmpty($violations);
    $this->assertEquals(2, $violations->count());

    $this->assertEquals('utm_link', $violations[0]->getPropertyPath());
    $this->assertEquals('utm_source', $violations[1]->getPropertyPath());

    $marketingLinkBatch = MarketingLink::create([]);
    $marketingLinkBatch->setSaveOptions([
      'batch_social' => TRUE,
    ]);
    $marketingLinkBatch->save();

    $batchViolations = $marketingLinkBatch->validate();

    $this->assertNotEmpty($batchViolations);
    $this->assertEquals(1, $batchViolations->count());

    $this->assertEquals('utm_link', $batchViolations[0]->getPropertyPath());
  }

  /**
   * Test marketing link field types.
   */
  #[DataProvider('marketingLinkFieldTypeProvider')]
  public function testMarketingLinkFieldTypes(string $fieldName, string $expectedField): void {
    $fieldManager = $this->container->get('entity_field.manager');

    $fields = $fieldManager->getFieldDefinitions('utm_dot_codes_marketing_link', 'utm_dot_codes_marketing_link');
    $this->assertArrayHasKey($fieldName, $fields, sprintf("Field '%s' is missing from the entity.", $fieldName));

    $field = $fields[$fieldName];
    $this->assertEquals($expectedField, $field->getType());
  }

  /**
   * Test marketing link field widget types.
   */
  #[DataProvider('marketingLinkWidgetTypeProvider')]
  public function testMarketingLinkFieldWidgetTypes(string $fieldName, ?string $expectedWidget): void {
    $form_display = $this->container->get('entity_display.repository')
      ->getFormDisplay('utm_dot_codes_marketing_link', 'utm_dot_codes_marketing_link', 'default');

    $this->assertNotNull($form_display, 'Could not retrieve form display.');

    $component = $form_display->getComponent($fieldName);

    if ($expectedWidget === NULL) {
      $this->assertNull($component, sprintf("Field '%s' should be hidden in the form.", $fieldName));
      return;
    }

    $this->assertNotNull($component, sprintf("Field '%s' is missing from the form.", $fieldName));
    $this->assertEquals($expectedWidget, $component['type'], sprintf("Field '%s' is wrong widget type.", $fieldName));
  }

  /**
   * Data provider for form display tests.
   *
   * @return array
   *   Array of field name and field widget settings.
   */
  public static function marketingLinkFieldTypeProvider(): array {
    return [
      [
        'fieldName' => 'label',
        'expectedField' => 'string_long',
      ],
      [
        'fieldName' => 'utm_link',
        'expectedField' => 'link',
      ],
      [
        'fieldName' => 'utm_source',
        'expectedField' => 'string',
      ],
      [
        'fieldName' => 'utm_medium',
        'expectedField' => 'string',
      ],
      [
        'fieldName' => 'utm_campaign',
        'expectedField' => 'string',
      ],
      [
        'fieldName' => 'utm_term',
        'expectedField' => 'string',
      ],
      [
        'fieldName' => 'utm_content',
        'expectedField' => 'string',
      ],
      [
        'fieldName' => 'shorturl',
        'expectedField' => 'uri',
      ],
      [
        'fieldName' => 'notes',
        'expectedField' => 'string_long',
      ],
      [
        'fieldName' => 'labels',
        'expectedField' => 'entity_reference',
      ],
      [
        'fieldName' => 'uid',
        'expectedField' => 'entity_reference',
      ],
      [
        'fieldName' => 'created',
        'expectedField' => 'created',
      ],
      [
        'fieldName' => 'changed',
        'expectedField' => 'changed',
      ],
    ];
  }

  /**
   * Data provider for form display tests.
   *
   * @return array
   *   Array of field name and field widget settings.
   */
  public static function marketingLinkWidgetTypeProvider(): array {
    return [
      [
        'fieldName' => 'label',
        'expectedWidget' => 'string_textarea',
      ],
      [
        'fieldName' => 'utm_link',
        'expectedWidget' => 'utm_dot_codes_url_check',
      ],
      [
        'fieldName' => 'utm_source',
        'expectedWidget' => 'string_textfield',
      ],
      [
        'fieldName' => 'utm_medium',
        'expectedWidget' => 'string_textfield',
      ],
      [
        'fieldName' => 'utm_campaign',
        'expectedWidget' => 'string_textfield',
      ],
      [
        'fieldName' => 'utm_term',
        'expectedWidget' => 'string_textfield',
      ],
      [
        'fieldName' => 'utm_content',
        'expectedWidget' => 'string_textfield',
      ],
      [
        'fieldName' => 'shorturl',
        'expectedWidget' => 'uri',
      ],
      [
        'fieldName' => 'notes',
        'expectedWidget' => 'string_textarea',
      ],
      [
        'fieldName' => 'labels',
        'expectedWidget' => 'entity_reference_autocomplete',
      ],
      [
        'fieldName' => 'uid',
        'expectedWidget' => 'entity_reference_autocomplete',
      ],
      [
        'fieldName' => 'created',
        'expectedWidget' => 'entity_reference_autocomplete',
      ],
      [
        'fieldName' => 'updated',
        'expectedWidget' => NULL,
      ],
    ];
  }

}
