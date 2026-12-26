<?php

namespace Drupal\Tests\utm_dot_codes\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test help hook.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_kernel')]
#[RunTestsInSeparateProcesses]
class HelpHooksTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'help',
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

    $this->installConfig(['system']);
    $this->installConfig(['utm_dot_codes']);
  }

  /**
   * Tests that hook_help returns utm_dot_codes help page.
   */
  public function testHelpPageHook(): void {
    $module_handler = $this->container->get('module_handler');

    $helpText = $module_handler->invoke(
      'utm_dot_codes',
      'help',
      [
        'help.page.utm_dot_codes',
        $this->container->get('current_route_match'),
      ]
    );

    $this->assertIsString($helpText);
    $this->assertStringContainsString('About utm.codes', $helpText);
  }

}
