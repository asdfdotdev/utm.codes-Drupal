<?php

namespace Drupal\Tests\utm_dot_codes\Unit;

use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Extension\ModuleHandler;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\key\KeyInterface;
use Drupal\key\KeyRepositoryInterface;
use Drupal\Tests\UnitTestCase;
use Drupal\utm_dot_codes\Attribute\LinkShortenerAttribute;
use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Enum\LinkShortenerFeature;
use Drupal\utm_dot_codes\Plugin\LinkShortener\Rebrandly;
use GuzzleHttp\ClientInterface;
use PHPUnit\Framework\Attributes\Group;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\LoggerInterface;

/**
 * Test Rebrandly link shortener plugin.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_unit')]
class PluginLinkShortenerRebrandlyTest extends UnitTestCase {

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
   * The stream.
   *
   * @var \Psr\Http\Message\StreamInterface
   */
  private StreamInterface $mockStream;

  /**
   * The response.
   *
   * @var \Psr\Http\Message\ResponseInterface
   */
  private ResponseInterface $mockResponse;

  /**
   * The client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  private ClientInterface $mockClient;

  /**
   * The logger channel factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  private LoggerChannelFactoryInterface $loggerChannelFactory;

  /**
   * The logger channel.
   *
   * @var \Psr\Log\LoggerInterface
   */
  private LoggerInterface $loggerChannel;

  /**
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  private MessengerInterface $messenger;

  /**
   * The container.
   *
   * @var \Drupal\Core\DependencyInjection\ContainerBuilder
   */
  private ContainerBuilder $container;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Mock config.
    $this->mockConfig = $this->createMock(ImmutableConfig::class);
    $this->mockConfig->expects($this->any())
      ->method('get')
      ->willReturnMap([
        ['shortener.api_key', NULL, $this->expectedApiKey],
        ['shortener.domain', NULL, 'test_domain_id'],
      ]);

    // Mock config factory.
    $this->mockConfigFactory = $this->createMock(ConfigFactory::class);
    $this->mockConfigFactory
      ->method('get')
      ->with('utm_dot_codes.settings')
      ->willReturn($this->mockConfig);

    // Mock module handler.
    $this->mockModuleHandler = $this->createMock(ModuleHandler::class);
    $this->mockModuleHandler->method('moduleExists')
      ->with('key')
      ->willReturn(TRUE);

    // Mock key and key repository.
    $this->mockKey = $this->createMock(KeyInterface::class);
    $this->mockKey->method('getKeyValue')->willReturn($this->expectedApiKeyValue);
    $this->mockKeyRepository = $this->createMock(KeyRepositoryInterface::class);
    $this->mockKeyRepository
      ->expects($this->any())
      ->method('getKey')
      ->with($this->expectedApiKey)
      ->willReturn($this->mockKey);

    // Mock client, response, and stream.
    $this->mockClient = $this->createMock(ClientInterface::class);
    $this->mockResponse = $this->createMock(ResponseInterface::class);
    $this->mockStream = $this->createMock(StreamInterface::class);

    // Mock logger channel and factory.
    $this->loggerChannel = $this->createMock(LoggerInterface::class);
    $this->loggerChannelFactory = $this->createMock(LoggerChannelFactoryInterface::class);

    // Mock messenger.
    $this->messenger = $this->createMock(MessengerInterface::class);

    // Setup container.
    $this->container = new ContainerBuilder();
    \Drupal::setContainer($this->container);
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    parent::tearDown();
    \Drupal::unsetContainer();
  }

  /**
   * Test Rebrandly link shortener plugin attributes.
   */
  public function testLinkShortenerAttributes() {
    $pluginAttributes = $this->getRebrandlyPluginAttributes();

    $this->assertEquals('utm_dot_codes_link_shortener_rebrandly', $pluginAttributes['id']);
    $this->assertEquals('Rebrandly', $pluginAttributes['label']);
    $this->assertEquals(
      new TranslatableMarkup('Shorten marketing links via the Rebrandly API.'),
      $pluginAttributes['description']
    );
    $this->assertEquals([LinkShortenerFeature::Shorten, LinkShortenerFeature::Domains], $pluginAttributes['features']);
    $this->assertEquals('https://api.rebrandly.com/v1', $pluginAttributes['api_url']);
    $this->assertEquals(
      [
        LinkShortenerFeature::Shorten->value => '/links',
        LinkShortenerFeature::Domains->value => '/domains',
      ],
      $pluginAttributes['endpoints']
    );
  }

  /**
   * Test Rebrandly link shortener getShortUrl method.
   */
  public function testLinkShortenerShorten(): void {
    // Set mock stream.
    $this->mockStream->method('__toString')
      ->willReturnCallback(function () {
        return '{
          "domain": {
            "sharing": {
              "protocol": {
                "default": "https"
              }
            }
          },
          "shortUrl": "short.tld/xyz"
        }';
      });

    // Set mock response.
    $this->mockResponse->method('getBody')->willReturn($this->mockStream);

    // Set mock client.
    $this->mockClient->method('request')->willReturn($this->mockResponse);

    $rebrandly = new Rebrandly(
      [],
      'utm_dot_codes_link_shortener_rebrandly',
      $this->getRebrandlyPluginAttributes(),
      $this->mockClient,
      $this->mockConfigFactory,
      $this->mockModuleHandler,
      $this->mockKeyRepository,
    );

    $this->assertEquals(
      'https://short.tld/xyz',
      $rebrandly->getShortUrl('https://utm.codes?utm_campaing=testing', $this->createMock(MarketingLink::class)),
    );
  }

  /**
   * Test Rebrandly link shortener getShortUrl method with invalid response.
   */
  public function testLinkShortenerShortenInvalid(): void {
    // Set mock stream.
    $this->mockStream->method('__toString')
      ->willReturnCallback(function () {
        return '{
          "shortUrl": "short.tld/xyz"
        }';
      });

    // Set mock response.
    $this->mockResponse->method('getBody')->willReturn($this->mockStream);

    // Set mock client.
    $this->mockClient->method('request')->willReturn($this->mockResponse);

    // Set mock logger.
    $this->loggerChannel->expects($this->once())
      ->method('error')
      ->with($this->isInstanceOf(TranslatableMarkup::class));

    // Set logger factory.
    $this->loggerChannelFactory->expects($this->any())
      ->method('get')
      ->willReturn($this->loggerChannel);

    // Set messenger.
    $this->messenger->expects($this->once())
      ->method('addError')
      ->with($this->isInstanceOf(TranslatableMarkup::class));

    $rebrandly = new Rebrandly(
      [],
      'utm_dot_codes_link_shortener_rebrandly',
      $this->getRebrandlyPluginAttributes(),
      $this->mockClient,
      $this->mockConfigFactory,
      $this->mockModuleHandler,
      $this->mockKeyRepository,
    );

    // Set mocked container services.
    $this->container->set('logger.factory', $this->loggerChannelFactory);
    $this->container->set('messenger', $this->messenger);

    $rebrandly->setLoggerFactory($this->loggerChannelFactory);
    $rebrandly->setStringTranslation($this->getStringTranslationStub());

    $this->assertEquals(
      '',
      $rebrandly->getShortUrl('https://utm.codes?utm_campaing=testing', $this->createMock(MarketingLink::class)),
    );
  }

  /**
   * Test Rebrandly link shortener custom domains method.
   */
  public function testLinkShortenerDomains(): void {
    $this->mockStream->method('__toString')
      ->willReturnCallback(function () {
        return '[
          {
            "id": "cf6wte89w74y0rt2ihydfq67eyi193gx",
            "fullName": "custom.shrt.tld",
            "status": {
              "dns": "verified"
            },
            "active": true
          },
          {
            "id": "df6t249o23u45htfq8y67ewgtdakisu4",
            "fullName": "disabled.shrt.tld",
            "status": {
              "dns": "verified"
            },
            "active": false
          }
        ]';
      });

    $this->mockResponse->method('getBody')->willReturn($this->mockStream);
    $this->mockClient->method('request')->willReturn($this->mockResponse);

    $rebrandly = new Rebrandly(
      [],
      'utm_dot_codes_link_shortener_rebrandly',
      $this->getRebrandlyPluginAttributes(),
      $this->mockClient,
      $this->mockConfigFactory,
      $this->mockModuleHandler,
      $this->mockKeyRepository,
    );

    $this->assertEquals(
      [
        '' => 'rebrand.ly - (default)',
        'cf6wte89w74y0rt2ihydfq67eyi193gx' => 'custom.shrt.tld - (cf6wte89w74y0rt2ihydfq67eyi193gx)',
      ],
      $rebrandly->getCustomDomains(),
    );
  }

  /**
   * Test Rebrandly link shortener custom domains method with invalid response.
   */
  public function testLinkShortenerDomainsInvalid(): void {
    // Set mock stream.
    $this->mockStream->method('__toString')
      ->willReturnCallback(function () {
        return '[
          {
            "id": "cf6wte89w74y0rt2ihydfq67eyi193gx",
            "fullName": "unverified.shrt.tld",
            "status": {
              "dns": ""
            },
            "active": true
          },
          {
            "id": "df6t249o23u45htfq8y67ewgtdakisu4",
            "fullName": "disabled.shrt.tld",
            "status": {
              "dns": "verified"
            },
            "active": false
          }
        ]';
      });

    // Set mock response.
    $this->mockResponse->method('getBody')->willReturn($this->mockStream);

    // Set mock client.
    $this->mockClient->method('request')->willReturn($this->mockResponse);

    // Set logger factory.
    $this->loggerChannelFactory->expects($this->any())
      ->method('get')
      ->willReturn($this->loggerChannel);

    // Set messenger.
    $this->messenger->expects($this->once())
      ->method('addError')
      ->with($this->isInstanceOf(TranslatableMarkup::class));

    $rebrandly = new Rebrandly(
      [],
      'utm_dot_codes_link_shortener_rebrandly',
      $this->getRebrandlyPluginAttributes(),
      $this->mockClient,
      $this->mockConfigFactory,
      $this->mockModuleHandler,
      $this->mockKeyRepository,
    );

    // Set mocked container services.
    $this->container->set('logger.factory', $this->loggerChannelFactory);
    $this->container->set('messenger', $this->messenger);

    $rebrandly->setLoggerFactory($this->loggerChannelFactory);
    $rebrandly->setStringTranslation($this->getStringTranslationStub());

    $this->assertEquals(
      [
        '' => 'rebrand.ly - (default)',
      ],
      $rebrandly->getCustomDomains(),
    );
  }

  /**
   * Get attributes from Rebrandly plugin class.
   *
   * @return array
   *   Array of plugin attributes.
   */
  private function getRebrandlyPluginAttributes() {
    $reflection = new \ReflectionClass(Rebrandly::class);
    $attributes = $reflection->getAttributes(LinkShortenerAttribute::class);

    $pluginAttribute = $attributes[0];
    $pluginAttributeArguments = $pluginAttribute->getArguments();

    return $pluginAttributeArguments;
  }

}
