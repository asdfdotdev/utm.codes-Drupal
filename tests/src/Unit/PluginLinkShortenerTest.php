<?php

namespace Drupal\Tests\utm_dot_codes\Unit;

use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Extension\ModuleHandler;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\key\KeyInterface;
use Drupal\key\KeyRepositoryInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\utm_dot_codes\Attribute\LinkShortenerAttribute;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;
use Drupal\utm_dot_codes\Plugin\LinkShortenerBase;
use Drupal\utm_dot_codes\Plugin\LinkShortenerManager;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use GuzzleHttp\ClientInterface;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;

/**
 * Test link shortener plugin.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_unit')]
class PluginLinkShortenerTest extends UnitTestCase {

  /**
   * Shortner plugin id.
   *
   * @var string
   */
  private string $expectedId = 'utm_dot_codes_link_shortener_test';

  /**
   * Shortener plugin label.
   *
   * @var string|TranslatableMarkup
   */
  private string|TranslatableMarkup $expectedLabel = 'Test Shortener';

  /**
   * Shortener plugin description.
   *
   * @var string|TranslatableMarkup|null
   */
  private string|TranslatableMarkup|null $expectedDescription = 'A fake shorener for testing plugins.';

  /**
   * Shortener plugin features.
   *
   * @var array
   */
  private array $expectedFeatures = [
    LinkShortenerFeature::Shorten,
    LinkShortenerFeature::Domains,
  ];

  /**
   * Shortener plugin api url.
   *
   * @var string
   */
  private string $expectedApiUrl = 'https://fake.shortener.tld/v1';

  /**
   * Shortener plugin api endpoints.
   *
   * @var array|string[]
   */
  private array $expectedEndpoints = [
    LinkShortenerFeature::Shorten->value => '/test/shorten',
    LinkShortenerFeature::Domains->value => '/test/domains',
  ];

  /**
   * Shortener api key machine name.
   *
   * @var string
   */
  private string $expectedApiKey = 'test_key_machine_name';

  /**
   * Shortener api key value.
   *
   * @var string
   */
  private string $expectedApiKeyValue = '3c9ff29b4a9c8e8d8d8e9c5f5e5d5c5b5a5a5959585756555453525150494847';

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactory
   */
  private ConfigFactory $mockConfigFactory;

  /**
   * The config.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  private ImmutableConfig $mockConfig;

  /**
   * Thee module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  private ModuleHandlerInterface $mockModuleHandler;

  /**
   * The key repository.
   *
   * @var \Drupal\key\KeyRepositoryInterface
   */
  private KeyRepositoryInterface $mockKeyRepository;

  /**
   * The test key.
   *
   * @var \Drupal\key\KeyInterface
   */
  private KeyInterface $mockKey;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->mockConfig = $this->createMock(ImmutableConfig::class);
    $this->mockConfig->method('get')
      ->with('shortener.api_key')
      ->willReturn($this->expectedApiKey);

    $this->mockConfigFactory = $this->createMock(ConfigFactory::class);
    $this->mockConfigFactory
      ->method('get')
      ->with('utm_dot_codes.settings')
      ->willReturn($this->mockConfig);
  }

  /**
   * Create a test plugin with provided settings.
   *
   * @param bool $keyModuleInstalled
   *   Should the key module be mocked ("installed") for the test.
   * @param $keyAvailable
   *   Should a key be mocked for the test
   *
   * @return \Drupal\utm_dot_codes\Plugin\LinkShortenerBase
   *   A test link shortener plugin class.
   */
  private function getTestLinkShortenerPlugin(bool $keyModuleInstalled = TRUE, $keyAvailable = TRUE): LinkShortenerBase {
    // Mock module handler.
    $this->mockModuleHandler = $this->createMock(ModuleHandler::class);
    $this->mockModuleHandler->method('moduleExists')
      ->with('key')
      ->willReturn($keyModuleInstalled);

    // Mock key and key repository.
    $this->mockKey = $this->createMock(KeyInterface::class);
    $this->mockKey->method('getKeyValue')->willReturn($this->expectedApiKeyValue);
    $keyReturn = $keyAvailable ? $this->mockKey : NULL;
    $this->mockKeyRepository = $this->createMock(KeyRepositoryInterface::class);
    $this->mockKeyRepository
      ->expects($this->any())
      ->method('getKey')
      ->with($this->expectedApiKey)
      ->willReturn($keyReturn);

    // Create plugin manager.
    $shortenerManager = new LinkShortenerManager(
      new \ArrayObject(['Drupal\utm_dot_codes' => 'modules/custom/utm_dot_codes/src']),
      $this->createMock(CacheBackendInterface::class),
      $this->createMock(ModuleHandlerInterface::class),
    );
    $this->assertNotNull($shortenerManager);

    // Create plugin definitions and test plugin.
    $pluginDefinition = [
      'id' => $this->expectedId,
      'label' => $this->expectedLabel,
      'description' => $this->expectedDescription,
      'features' => $this->expectedFeatures,
      'api_url' => $this->expectedApiUrl,
      'endpoints' => $this->expectedEndpoints,
    ];
    $testPlugin = new class(
      [],
      $this->expectedId,
      $pluginDefinition,
      $this->createMock(ClientInterface::class),
      $this->mockConfigFactory,
      $this->mockModuleHandler,
      $this->mockKeyRepository,
    ) extends LinkShortenerBase {

      /**
       * {@inheritdoc}
       */
      public function getShortUrl(string $url, MarketingLink $marketingLink): string {
        return 'https://shrt.tld/xyz';
      }

      /**
       * {@inheritdoc}
       */
      public function getCustomDomains(): array {
        return [
          '' => 'short.tld - (default)',
          'custom-id-abc-123' => 'custom.domain.tld - (custom-id-abc-123)',
        ];
      }

    };

    // Maybe mock logger.
    if (!$keyModuleInstalled || !$keyAvailable) {
      $logger = $this->createMock(LoggerInterface::class);

      if (!$keyModuleInstalled) {
        $logger->expects($this->once())
          ->method('warning')
          ->with($this->stringContains('Key module is unavailable. Please install key module.'));
      }
      elseif (!$keyAvailable) {
        $logger->expects($this->once())
          ->method('warning')
          ->with($this->stringContains('Configured key no longer available in repository.'));
      }

      $loggerFactory = $this->createMock(LoggerChannelFactoryInterface::class);
      $loggerFactory->expects($this->any())
        ->method('get')
        ->willReturn($logger);

      $testPlugin->setLoggerFactory($loggerFactory);
    }

    return $testPlugin;
  }

  /**
   * Test link shortener plugin manager and base class.
   *
   * Note: container use and plugin discovery are tested in the kernel test.
   *
   * @see Drupal\Tests\utm_dot_codes\Kernel\PluginLinkShortenerTest
   */
  public function testPluginBaseClassAndManager(): void {
    $testPlugin = $this->getTestLinkShortenerPlugin();

    $this->assertEquals($this->expectedId, $testPlugin->getId());
    $this->assertEquals($this->expectedLabel, $testPlugin->getLabel());
    $this->assertEquals($this->expectedDescription, $testPlugin->getDescription());
    $this->assertEquals($this->expectedFeatures, $testPlugin->getFeatures());
    $this->assertEquals($this->expectedApiUrl, $testPlugin->getApiUrl());
    $this->assertEquals(
      $this->expectedEndpoints[LinkShortenerFeature::Shorten->value],
      $testPlugin->getApiEndpoint(LinkShortenerFeature::Shorten)
    );
    $this->assertEquals(
      $this->expectedEndpoints[LinkShortenerFeature::Domains->value],
      $testPlugin->getApiEndpoint(LinkShortenerFeature::Domains)
    );
    $this->assertEquals(
      'https://shrt.tld/xyz',
      $testPlugin->getShortUrl('https://utm.codes?utm_campaing=testing', $this->createMock(MarketingLink::class)),
    );
    $this->assertEquals($this->expectedApiKeyValue, $testPlugin->getApiKey());
    $this->assertEquals(
      [
        '' => 'short.tld - (default)',
        'custom-id-abc-123' => 'custom.domain.tld - (custom-id-abc-123)',
      ],
      $testPlugin->getCustomDomains(),
    );
  }

  /**
   * Test link shortener attribute properties.
   */
  public function testPluginAttribute(): void {
    $attribute = new LinkShortenerAttribute(
     id: $this->expectedId,
     label: $this->expectedLabel,
     description: $this->expectedDescription,
     features: $this->expectedFeatures,
     api_url: $this->expectedApiUrl,
     endpoints: $this->expectedEndpoints,
    );

    $this->assertEquals($this->expectedId, $attribute->id);
    $this->assertEquals($this->expectedLabel, $attribute->label);
    $this->assertEquals($this->expectedDescription, $attribute->description);
    $this->assertEquals($this->expectedFeatures, $attribute->features);
    $this->assertEquals($this->expectedApiUrl, $attribute->api_url);
    $this->assertEquals($this->expectedEndpoints, $attribute->endpoints);
    $this->assertEqualsCanonicalizing(
     ['id', 'label', 'description', 'features', 'api_url', 'endpoints'],
     array_keys(get_class_vars(LinkShortenerAttribute::class))
    );
  }

  /**
   * Test link shortener logging.
   */
  public function testPluginLoggingNoKey(): void {
    $testPlugin = $this->getTestLinkShortenerPlugin(TRUE, FALSE);
    $testPlugin->getApiKey();
  }

}
