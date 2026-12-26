<?php

namespace Drupal\Tests\utm_dot_codes\Unit\Plugin;

use Drupal\Tests\UnitTestCase;
use Drupal\utm_dot_codes\Attribute\SocialAttribute;
use Drupal\utm_dot_codes\Plugin\Social\Discord;
use Drupal\utm_dot_codes\Plugin\Social\Facebook;
use Drupal\utm_dot_codes\Plugin\Social\FacebookMessenger;
use Drupal\utm_dot_codes\Plugin\Social\GitHub;
use Drupal\utm_dot_codes\Plugin\Social\Instagram;
use Drupal\utm_dot_codes\Plugin\Social\LinkedIn;
use Drupal\utm_dot_codes\Plugin\Social\Reddit;
use Drupal\utm_dot_codes\Plugin\Social\Snapchat;
use Drupal\utm_dot_codes\Plugin\Social\Telegram;
use Drupal\utm_dot_codes\Plugin\Social\TikTok;
use Drupal\utm_dot_codes\Plugin\Social\Twitter;
use Drupal\utm_dot_codes\Plugin\Social\WeChat;
use Drupal\utm_dot_codes\Plugin\Social\Weibo;
use Drupal\utm_dot_codes\Plugin\Social\WhatsApp;
use Drupal\utm_dot_codes\Plugin\Social\YouTube;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Test Social Plugins included with utm_dot_codes.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_unit')]
class PluginSocialIncludedTest extends UnitTestCase {

  /**
   * Tests attributes for included social plugins.
   */
  #[DataProvider('includedSocialPluginsProvider')]
  public function testIncludedSocialPluginAttributes(
    string $className,
    string $expectedId,
    string $expectedLabel,
    string $expectedValue,
    string $expectedCssClass,
  ): void {
    $reflection = new \ReflectionClass($className);
    $attributes = $reflection->getAttributes(SocialAttribute::class);

    $pluginSocialAttribute = $attributes[0];
    $socialAttributeArguments = $pluginSocialAttribute->getArguments();

    $this->assertNotEmpty(
      $attributes,
      sprintf("%s is missing #[SocialAttribute] which is required for Social plugins.", $className),
    );
    $this->assertEquals($expectedId, $socialAttributeArguments['id']);
    $this->assertEquals($expectedLabel, $socialAttributeArguments['label']);
    $this->assertEquals($expectedValue, $socialAttributeArguments['value']);
    $this->assertEquals($expectedCssClass, $socialAttributeArguments['css_class']);
  }

  /**
   * Data provider to test included Social plugins.
   */
  public static function includedSocialPluginsProvider(): array {
    return [
      'Discord Social Plugin'  => [
        Discord::class,
        'utm_dot_codes_social_discord',
        'Discord',
        'discord',
        'fa-brands fa-discord',
      ],
      'Facebook Social Plugin'  => [
        Facebook::class,
        'utm_dot_codes_social_facebook',
        'Facebook',
        'facebook',
        'fa-brands fa-facebook-f',
      ],
      'Facebook Messenger Social Plugin'  => [
        FacebookMessenger::class,
        'utm_dot_codes_social_facebook_messenger',
        'Facebook Messenger',
        'facebook-messenger',
        'fa-brands fa-facebook-messenger',
      ],
      'GitHub Social Plugin'  => [
        GitHub::class,
        'utm_dot_codes_social_github',
        'GitHub',
        'github',
        'fab fa-github',
      ],
      'Instagram Social Plugin'  => [
        Instagram::class,
        'utm_dot_codes_social_instagram',
        'Instagram',
        'instagram',
        'fa-brands fa-instagram',
      ],
      'LinkedIn Social Plugin'  => [
        LinkedIn::class,
        'utm_dot_codes_social_linkedin',
        'LinkedIn',
        'linkedin',
        'fa-brands fa-linkedin',
      ],
      'Reddit Social Plugin'  => [
        Reddit::class,
        'utm_dot_codes_social_reddit',
        'Reddit',
        'reddit',
        'fa-brands fa-reddit-alien',
      ],
      'Snapchat Social Plugin'  => [
        Snapchat::class,
        'utm_dot_codes_social_snapchat',
        'Snapchat',
        'snapchat',
        'fa-brands fa-snapchat',
      ],
      'Telegram Social Plugin'  => [
        Telegram::class,
        'utm_dot_codes_social_telegram',
        'Telegram',
        'telegram',
        'fa-brands fa-telegram',
      ],
      'TikTok Social Plugin'  => [
        TikTok::class,
        'utm_dot_codes_social_tiktok',
        'TikTok',
        'tiktok',
        'fa-brands fa-tiktok',
      ],
      'Twitter (X) Social Plugin'  => [
        Twitter::class,
        'utm_dot_codes_social_twitter',
        'X (Twitter)',
        'x-twitter',
        'fa-brands fa-x-twitter',
      ],
      'WeChat Social Plugin'  => [
        WeChat::class,
        'utm_dot_codes_social_wechat',
        'WeChat',
        'wechat',
        'fa-brands fa-weixin',
      ],
      'Weibo Social Plugin'  => [
        Weibo::class,
        'utm_dot_codes_social_weibo',
        'Weibo',
        'weibo',
        'fa-brands fa-weibo',
      ],
      'WhatsApp Social Plugin'  => [
        WhatsApp::class,
        'utm_dot_codes_social_whatsapp',
        'WhatsApp',
        'whatsapp',
        'fa-brands fa-whatsapp',
      ],
      'YouTube Social Plugin'  => [
        YouTube::class,
        'utm_dot_codes_social_youtube',
        'YouTube',
        'youtube',
        'fa-brands fa-youtube',
      ],
    ];
  }

}
