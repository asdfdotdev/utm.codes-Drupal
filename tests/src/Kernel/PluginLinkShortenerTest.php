<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;
use Drupal\utm_dot_codes\Plugin\LinkShortenerInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test social plugin manager and testable social plugin.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class PluginLinkShortenerTest extends KernelTestBase {

  /**
   * Test key machine name.
   *
   * @var string
   */
  protected string $testKeyMachineName = 'test_shortener_api_test_key';

  /**
   * Test key value.
   *
   * @var string
   */
  protected string $testKeyValue = '3c9ff29b4a9c8e8d8d8e9c5f5e5d5c5b5a5a5959585756555453525150494847';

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
    'key',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('utm_dot_codes_marketing_link');
    $this->installEntitySchema('key');

    $this->installConfig(['utm_dot_codes']);
    $this->installConfig(['key']);

    $this->container->get('entity_type.manager')->getStorage('key')->create([
      'id' => $this->testKeyMachineName,
      'label' => 'Link Shortener Test Key',
      'key_provider' => 'config',
      'key_provider_settings' => [
        'key_value' => $this->testKeyValue,
      ],
    ])->save();

    $this->container->get('config.factory')
      ->getEditable('utm_dot_codes.settings')
      ->set('shortener.api_key', $this->testKeyMachineName)
      ->save();
  }

  /**
   * Tests social plugin integration within the Drupal service container.
   *
   * Note: Code coverage metrics for social plugins are captured isolated
   * from the container boot cycle within the corresponding unit test suite.
   *
   * @see Drupal\Tests\utm_dot_codes\Unit\LinkShortenerTest
   */
  public function testSocialPluginManager() {
    $testMarketingLink = $this->createMock(MarketingLink::class);

    $manager = $this->container->get('plugin.manager.utm_dot_codes_link_shorten');
    $myLinkShortener = $manager->createInstance('utm_dot_codes_link_shorten_myshortener');

    $this->assertNotNull($myLinkShortener);
    $this->assertInstanceOf(LinkShortenerInterface::class, $myLinkShortener);
    $this->assertEquals('utm_dot_codes_link_shorten_myshortener', $myLinkShortener->getId());
    $this->assertEquals('My Shortener', $myLinkShortener->getLabel());
    $this->assertEquals(
      'https://short.tld/abc123',
      $myLinkShortener->getShortUrl('https://utm.codes/?utm_campaign=testing', $testMarketingLink),
    );
    $this->assertEquals(
      [
        '' => 'short.tld - (default)',
        'custom-id-abc-123' => 'custom.domain.tld - (custom-id-abc-123)',
      ],
      $myLinkShortener->getCustomDomains(),
    );

    $this->assertEquals('utm_dot_codes_link_shorten_myshortener', $myLinkShortener->getId());
    $this->assertEquals('My Shortener', $myLinkShortener->getLabel());
    $this->assertEquals(
      [LinkShortenerFeature::Shorten, LinkShortenerFeature::Domains],
      $myLinkShortener->getFeatures()
    );
    $this->assertEquals('https://api.test.tld/v1', $myLinkShortener->getApiUrl());
    $this->assertEquals('/my/links', $myLinkShortener->getApiEndpoint(LinkShortenerFeature::Shorten));
    $this->assertEquals('/my/domains', $myLinkShortener->getApiEndpoint(LinkShortenerFeature::Domains));
    $this->assertEquals($this->testKeyValue, $myLinkShortener->getApiKey());
  }

}
