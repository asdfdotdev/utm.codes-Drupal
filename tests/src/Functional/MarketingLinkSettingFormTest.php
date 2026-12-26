<?php

namespace Drupal\Tests\utm_dot_codes\Functional;

use Drupal\Core\Url;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test marketing link setting form submission.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_functional')]
#[RunTestsInSeparateProcesses]
class MarketingLinkSettingFormTest extends BrowserTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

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
    'key',
    'utm_dot_codes',
    'utm_dot_codes_link_shortener_test',
    'utm_dot_codes_social_test',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $admin = $this->createUser([], 'admin_' . uniqid(), TRUE);
    $this->drupalLogin($admin);

    // Create Key.
    $this->drupalGet('/admin/config/system/keys/add');
    $this->submitForm([
      'label' => 'My Shortener Test Key',
      'id' => 'my_shortener_test_key',
      'key_type' => 'authentication',
      'key_provider' => 'config',
      'key_input_settings[key_value]' => 'test-api-key',
    ], 'Save');
  }

  /**
   * Test form submission.
   */
  public function testFormSubmit(): void {
    $url = Url::fromRoute('entity.utm_dot_codes_marketing_link.settings')->toString();
    $expectedUrl = base_path() . 'admin/config/utm-dot-codes-marketing-link';
    $this->assertEquals($expectedUrl, $url);

    $this->drupalGet($url);
    $this->assertStringContainsString('/admin/config/utm-dot-codes-marketing-link', $this->getUrl());

    $config = $this->config('utm_dot_codes.settings');
    $config->get('utm_dot_codes.settings');

    $this->assertEquals(NULL, $config->get('filter.lowercase'));
    $this->assertEquals(NULL, $config->get('filter.alphanumeric'));
    $this->assertEquals(NULL, $config->get('filter.nospaces'));
    $this->assertEquals(NULL, $config->get('notes.preview'));
    $this->assertEquals(NULL, $config->get('notes.truncate'));
    $this->assertEquals(NULL, $config->get('social'));
    $this->assertEquals(NULL, $config->get('shortener.service'));
    $this->assertEquals(NULL, $config->get('shortener.api_key'));
    $this->assertEquals(NULL, $config->get('shortener.domain'));

    $this->submitForm(
      [
        'lowercase' => TRUE,
        'alphanumeric' => TRUE,
        'nospaces' => TRUE,
        'notes_preview' => TRUE,
        'notes_preview_truncate' => 150,
        'social_options[discord]' => TRUE,
        'social_options[facebook]' => TRUE,
        'social_options[facebook-messenger]' => TRUE,
        'social_options[github]' => TRUE,
        'social_options[instagram]' => TRUE,
        'social_options[linkedin]' => TRUE,
        'social_options[mysocial]' => TRUE,
        'social_options[reddit]' => TRUE,
        'social_options[snapchat]' => TRUE,
        'social_options[telegram]' => TRUE,
        'social_options[tiktok]' => TRUE,
        'social_options[wechat]' => TRUE,
        'social_options[weibo]' => TRUE,
        'social_options[whatsapp]' => TRUE,
        'social_options[x-twitter]' => TRUE,
        'social_options[youtube]' => TRUE,
        'service' => 'utm_dot_codes_link_shorten_myshortener',
        'api_key' => 'my_shortener_test_key',
        'shortener_domains_update' => TRUE,
      ],
      'edit-submit',
    );

    $this->submitForm(
      [
        'utm_dot_codes_link_shorten_myshortener_domains' => 'custom-id-abc-123',
      ],
      'edit-submit',
    );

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
      'mysocial' => 'mysocial',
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
