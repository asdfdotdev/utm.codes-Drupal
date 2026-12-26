<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\utm_dot_codes\Plugin\SocialInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test social plugin manager and testable social plugin.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class PluginSocialTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'utm_dot_codes',
    'utm_dot_codes_social_test',
  ];

  /**
   * Test social plugin integration within the Drupal service container.
   *
   * Note: Code coverage for social plugins is tested in the unit test.
   *
   * @see Drupal\Tests\utm_dot_codes\Unit\PluginSocialTest
   */
  public function testSocialPluginManager() {
    $manager = $this->container->get('plugin.manager.utm_dot_codes_social');
    $mySocial = $manager->createInstance('utm_dot_codes_social_mysocial');

    $this->assertNotNull($mySocial);
    $this->assertInstanceOf(SocialInterface::class, $mySocial);
    $this->assertEquals('utm_dot_codes_social_mysocial', $mySocial->getId());
    $this->assertEquals('My Social', $mySocial->getLabel());
    $this->assertEquals('mysocial', $mySocial->getValue());
    $this->assertEquals('fa-solid fa-vial-circle-check', $mySocial->getCssClass());
  }

}
