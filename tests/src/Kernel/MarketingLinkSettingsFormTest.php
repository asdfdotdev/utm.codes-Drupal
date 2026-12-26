<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\key\Entity\Key;
use Drupal\Tests\utm_dot_codes\Traits\MarketingLinkTestTrait;
use Drupal\utm_dot_codes\Form\MarketingLinkSettingsForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test marketing link list filter form.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class MarketingLinkSettingsFormTest extends KernelTestBase {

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
    $this->installConfig(['utm_dot_codes']);
  }

  /**
   * Create filter form for testing.
   *
   * @return \Drupal\utm_dot_codes\Form\MarketingLinkSettingsForm
   *   The form.
   */
  private function createMarketingLinkSettingsForm(): MarketingLinkSettingsForm {
    return new MarketingLinkSettingsForm(
      $this->container->get('config.factory'),
      $this->container->get('config.typed'),
      $this->container->get('plugin.manager.utm_dot_codes_social'),
      $this->container->get('plugin.manager.utm_dot_codes_link_shorten'),
      $this->container->get('module_handler'),
    );
  }

  /**
   * Test form id.
   */
  public function testFormId() {
    $form = $this->createMarketingLinkSettingsForm();

    $this->assertEquals('utm_dot_codes_marketing_link_settings', $form->getFormId());
  }

  /**
   * Test form title.
   */
  public function testFormTitle() {
    $form = $this->createMarketingLinkSettingsForm();

    $this->assertEquals('Marketing Link Settings', $form->getFormTitle());
  }

  /**
   * Test filter form input options without key module.
   */
  public function testFormInputsWithoutKey() {
    $form = $this->createMarketingLinkSettingsForm();
    $formState = new FormState();
    $formArray = $form->buildForm([], $formState);

    $this->assertEquals(['utm_dot_codes/font-awesome', 'utm_dot_codes/form-config'], $formArray['#attached']['library']);
    $this->assertEquals('checkbox', $formArray['filter']['lowercase']['#type']);
    $this->assertEquals('checkbox', $formArray['filter']['alphanumeric']['#type']);
    $this->assertEquals('checkbox', $formArray['filter']['nospaces']['#type']);
    $this->assertEquals('checkbox', $formArray['additional']['notes_preview']['#type']);
    $this->assertEquals('number', $formArray['additional']['notes_preview_truncate']['#type']);
    $this->assertEquals('checkboxes', $formArray['social']['social_options']['#type']);
    $this->assertEquals('markup', $formArray['shortener']['no_key_module']['#type']);
    $this->assertArrayNotHasKey('instructions', $formArray['shortener']);
    $this->assertArrayNotHasKey('service', $formArray['shortener']);
    $this->assertArrayNotHasKey('api_key', $formArray['shortener']);
    $this->assertArrayNotHasKey('instructions', $formArray['shortener']);
    $this->assertArrayNotHasKey('shortener_domains_update', $formArray['shortener']);
  }

  /**
   * Test filter form input options with key module.
   */
  public function testFormInputsWithKey() {
    \Drupal::service('module_installer')->install(['key']);

    $form = $this->createMarketingLinkSettingsForm();
    $formState = new FormState();
    $formArray = $form->buildForm([], $formState);

    $this->assertEquals(['utm_dot_codes/font-awesome', 'utm_dot_codes/form-config'], $formArray['#attached']['library']);
    $this->assertEquals('checkbox', $formArray['filter']['lowercase']['#type']);
    $this->assertEquals('checkbox', $formArray['filter']['alphanumeric']['#type']);
    $this->assertEquals('checkbox', $formArray['filter']['nospaces']['#type']);
    $this->assertEquals('checkbox', $formArray['additional']['notes_preview']['#type']);
    $this->assertEquals('number', $formArray['additional']['notes_preview_truncate']['#type']);
    $this->assertEquals('checkboxes', $formArray['social']['social_options']['#type']);
    $this->assertArrayNotHasKey('no_key_module', $formArray['shortener']);
    $this->assertArrayHasKey('instructions', $formArray['shortener']);
    $this->assertArrayHasKey('service', $formArray['shortener']);
    $this->assertArrayHasKey('api_key', $formArray['shortener']);
    $this->assertArrayHasKey('instructions', $formArray['shortener']);
    $this->assertArrayHasKey('shortener_domains_update', $formArray['shortener']);
  }

  /**
   * Test form submission.
   */
  public function testFormSubmit() {
    \Drupal::service('module_installer')->install(['key']);

    $this->installConfig(['key']);
    $this->installEntitySchema('key');

    $key = Key::create([
      'id' => 'my_shortener_test_key',
      'label' => 'My Shortener Test Key',
      'key_type' => 'authentication',
      'key_provider' => 'config',
      'key_provider_settings' => [
        'key_value' => 'test-api-key',
      ],
    ]);
    $key->save();

    $form = $this->createMarketingLinkSettingsForm();
    $formState = new FormState();
    $formArray = $form->buildForm([], $formState);
    $formState->setValues([
      'lowercase' => TRUE,
      'alphanumeric' => TRUE,
      'nospaces' => TRUE,
      'notes_preview' => TRUE,
      'notes_preview_truncate' => 150,
      'social_options' => [
        'discord' => 'discord',
        'facebook' => 'facebook',
        'facebook-messenger' => 'facebook-messenger',
        'github' => 'github',
        'instagram' => 'instagram',
        'linkedin' => 'linkedin',
        'reddit' => 'reddit',
        'snapchat' => 'snapchat',
        'telegram' => 'telegram',
        'tiktok' => 'tiktok',
        'wechat' => 'wechat',
        'weibo' => 'weibo',
        'whatsapp' => 'whatsapp',
        'x-twitter' => 'x-twitter',
        'youtube' => 'youtube',
      ],
      'service' => 'utm_dot_codes_link_shorten_myshortener',
      'api_key' => $key->id(),
      'shortener_domains_update' => TRUE,
      'utm_dot_codes_link_shorten_myshortener_domains' => 'custom-id-abc-123',
    ]);
    $form->submitForm($formArray, $formState);

    $config = $this->config('utm_dot_codes.settings');

    $this->assertTrue($config->get('filter.lowercase'));
    $this->assertTrue($config->get('filter.alphanumeric'));
    $this->assertTrue($config->get('filter.nospaces'));
    $this->assertTrue($config->get('notes.preview'));
    $this->assertEquals(150, $config->get('notes.truncate'));
    $this->assertEquals([
      'discord' => 'discord',
      'facebook' => 'facebook',
      'facebook-messenger' => 'facebook-messenger',
      'github' => 'github',
      'instagram' => 'instagram',
      'linkedin' => 'linkedin',
      'reddit' => 'reddit',
      'snapchat' => 'snapchat',
      'telegram' => 'telegram',
      'tiktok' => 'tiktok',
      'wechat' => 'wechat',
      'weibo' => 'weibo',
      'whatsapp' => 'whatsapp',
      'x-twitter' => 'x-twitter',
      'youtube' => 'youtube',
    ], $config->get('social'));
    $this->assertEquals('utm_dot_codes_link_shorten_myshortener', $config->get('shortener.service'));
    $this->assertEquals('my_shortener_test_key', $config->get('shortener.api_key'));
    $this->assertEquals('custom-id-abc-123', $config->get('shortener.domain'));
  }

}
