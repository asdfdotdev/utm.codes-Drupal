<?php

namespace Drupal\Tests\utm_dot_codes\Kernel\Plugin\Field\FieldWidget;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;
use Drupal\entity_test\Entity\EntityTest;
use Drupal\Core\Form\FormState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the custom field widget.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class UrlCheckWidgetTest extends EntityKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'text',
    'options',
    'link',
    'utm_dot_codes',
  ];

  /**
   * The field name used for testing.
   *
   * @var string
   */
  protected $fieldName = 'field_custom_link';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    FieldStorageConfig::create([
      'field_name' => $this->fieldName,
      'entity_type' => 'entity_test',
      'type' => 'link',
    ])->save();

    FieldConfig::create([
      'field_name' => $this->fieldName,
      'entity_type' => 'entity_test',
      'bundle' => 'entity_test',
    ])->save();

    EntityFormDisplay::create([
      'targetEntityType' => 'entity_test',
      'bundle' => 'entity_test',
      'mode' => 'default',
      'status' => TRUE,
    ])->setComponent($this->fieldName, [
      'type' => 'utm_dot_codes_url_check',
      'settings' => [],
    ])->save();
  }

  /**
   * Test widget value massaging for link field storage.
   */
  #[DataProvider('formValueProvider')]
  public function testUrlCheckFormValues($testFormValue, $expectedSavedUriValue) {
    $entity = EntityTest::create(['name' => 'Test Entity']);
    $form_display = \Drupal::service('entity_display.repository')
      ->getFormDisplay('entity_test', 'entity_test', 'default');

    $form = [];
    $form_state = new FormState();
    $form_display->buildForm($entity, $form, $form_state);

    $this->assertArrayHasKey($this->fieldName, $form);

    $form_state->setValues([
      $this->fieldName => [
        0 => $testFormValue,
      ],
    ]);

    $form_display->extractFormValues($entity, $form, $form_state);

    $savedUri = $entity->get($this->fieldName)->uri;
    $this->assertEquals($expectedSavedUriValue, $savedUri);
  }

  /**
   * Data provider for widget value massaging test.
   *
   * @return array
   *   Array of field name and field widget settings.
   */
  public static function formValueProvider(): array {
    return [
      'Valid uri'  => [
        ['uri' => 'https://testing.tld'],
        'https://testing.tld',
      ],
      'Valid url_check uri'  => [
        ['url_check' => ['uri' => 'https://nested.testing.tld']],
        'https://nested.testing.tld',
      ],
      'Invalid value' => [
        ['value' => 'https://testing.tld'],
        '',
      ],
      'Empty value' => [
        ['' => ''],
        '',
      ],
    ];
  }

}
