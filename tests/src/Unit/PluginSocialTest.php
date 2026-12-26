<?php

namespace Drupal\Tests\utm_dot_codes\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\utm_dot_codes\Attribute\SocialAttribute;
use Drupal\utm_dot_codes\Plugin\SocialManager;
use Drupal\utm_dot_codes\Plugin\SocialBase;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * Test social plugin.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_unit')]
class PluginSocialTest extends UnitTestCase {

  /**
   * Social plugin id.
   *
   * @var string
   */
  private string $expectedId = 'utm_dot_codes_social_unitsocial';

  /**
   * Social plugin label.
   *
   * @var string
   */
  private string $expectedLabel = 'Test Social';

  /**
   * Social plugin value.
   *
   * @var string
   */
  private string $expectedValue = 'unittestsocial';

  /**
   * Social plugin css class.
   *
   * @var string
   */
  private string $expectedCssClass = 'fa-solid fa-vial-circle-check';

  /**
   * Test social plugin manager and social base class.
   *
   * Note: container use and plugin discovery are tested in the kernel test.
   *
   * @see Drupal\Tests\utm_dot_codes\Kernel\PluginSocialTest
   */
  public function testPluginBaseClassAndManager(): void {
    $namespaces = new \ArrayObject(['Drupal\utm_dot_codes' => 'modules/custom/utm_dot_codes/src']);
    $cacheBackend = $this->createMock(CacheBackendInterface::class);
    $moduleHandler = $this->createMock(ModuleHandlerInterface::class);
    $socialManager = new SocialManager($namespaces, $cacheBackend, $moduleHandler);

    $this->assertNotNull($socialManager);

    $pluginDefinition = [
      'id' => $this->expectedId,
      'label' => $this->expectedLabel,
      'value' => $this->expectedValue,
      'css_class' => $this->expectedCssClass,
    ];
    $testPlugin = new class([], $this->expectedId, $pluginDefinition) extends SocialBase {};

    $this->assertEquals($this->expectedId, $testPlugin->getId());
    $this->assertEquals($this->expectedLabel, $testPlugin->getLabel());
    $this->assertEquals($this->expectedValue, $testPlugin->getValue());
    $this->assertEquals($this->expectedCssClass, $testPlugin->getCssClass());
  }

  /**
   * Test social attribute properties.
   */
  public function testPluginAttribute(): void {
    $attribute = new SocialAttribute(
      id: $this->expectedId,
      label: $this->expectedLabel,
      value: $this->expectedValue,
      css_class: $this->expectedCssClass,
    );

    $this->assertEquals($this->expectedId, $attribute->id);
    $this->assertEquals($this->expectedLabel, $attribute->label);
    $this->assertEquals($this->expectedValue, $attribute->value);
    $this->assertEquals($this->expectedCssClass, $attribute->css_class);
    $this->assertEqualsCanonicalizing(
      ['id', 'label', 'value', 'css_class'],
      array_keys(get_class_vars(SocialAttribute::class))
    );
  }

}
