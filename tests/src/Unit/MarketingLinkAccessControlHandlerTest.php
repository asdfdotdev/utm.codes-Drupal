<?php

namespace Drupal\Tests\utm_dot_codes\Unit;

use Drupal\Core\Language\LanguageInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Cache\Context\CacheContextsManager;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Tests\UnitTestCase;
use Drupal\Core\Session\AccountInterface;
use Drupal\utm_dot_codes\MarketingLinkAccessControlHandler;
use Drupal\Core\Entity\EntityTypeInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * Marketing links access controller tests.
 */
#[Group('utm_dot_codes')]
#[Group('utm_dot_codes_unit')]
class MarketingLinkAccessControlHandlerTest extends UnitTestCase {

  /**
   * The entity.
   *
   * @var \Drupal\Core\Entity\EntityInterface
   */
  protected EntityInterface $entity;

  /**
   * The access control handler.
   *
   * @var \Drupal\utm_dot_codes\MarketingLinkAccessControlHandler
   */
  protected MarketingLinkAccessControlHandler $handler;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $container = new ContainerBuilder();

    $cacheContextsManager = $this->createMock(CacheContextsManager::class);
    $cacheContextsManager->method('assertValidTokens')->willReturn(TRUE);
    $container->set('cache_contexts_manager', $cacheContextsManager);

    $moduleHandler = $this->createMock(ModuleHandlerInterface::class);
    $moduleHandler->method('invokeAll')->willReturn([]);
    $moduleHandler->method('alter')->willReturn(NULL);
    $container->set('module_handler', $moduleHandler);

    \Drupal::setContainer($container);

    $entityType = $this->createMock(EntityTypeInterface::class);
    $entityType->method('id')->willReturn('utm_dot_codes_marketing_link');
    $entityType->method('getAdminPermission')->willReturn('administer utm_dot_codes_marketing_link');

    $this->handler = new MarketingLinkAccessControlHandler($entityType);

    $this->entity = $this->createMock(EntityInterface::class);
    $this->entity->method('bundle')->willReturn('utm_dot_codes_marketing_link');
    $this->entity->method('getEntityTypeId')->willReturn('utm_dot_codes_marketing_link');

    $language = $this->createMock(LanguageInterface::class);
    $language->method('getId')->willReturn('en');

    $this->entity = $this->createMock(EntityInterface::class);
    $this->entity->method('getEntityTypeId')->willReturn('your_custom_entity_id');
    $this->entity->method('bundle')->willReturn('your_custom_entity_id');

    $this->entity->method('language')->willReturn($language);
  }

  /**
   * Test administer access control for view, update, delete, create operations.
   */
  public function testAdministerPermission(): void {
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(1);
    $account->method('hasPermission')
      ->willReturnCallback(function ($permission) {
        if ($permission === 'administer utm_dot_codes_marketing_link') {
          return TRUE;
        }
        return FALSE;
      });

    $this->assertFalse($this->handler->access($this->entity, 'view', $account));
    $this->assertTrue($this->handler->access($this->entity, 'update', $account));
    $this->assertTrue($this->handler->access($this->entity, 'delete', $account));
    $this->assertTrue($this->handler->createAccess('utm_dot_codes_marketing_link', $account));
  }

  /**
   * Test access control for view operation.
   */
  public function testViewAccess(): void {
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(1);
    $account->method('hasPermission')
      ->willReturnMap([
        ['administer utm_dot_codes_marketing_link', FALSE],
        ['view utm_dot_codes_marketing_link', TRUE],
      ]);

    $this->assertFalse($this->handler->access($this->entity, 'view', $account));
  }

  /**
   * Tests access control for update operation.
   */
  public function testUpdateAccess(): void {
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(1);
    $account->method('hasPermission')
      ->willReturnMap([
        ['administer utm_dot_codes_marketing_link', FALSE],
        ['edit utm_dot_codes_marketing_link', TRUE],
      ]);

    $this->assertTrue($this->handler->access($this->entity, 'update', $account));
  }

  /**
   * Test access control for delete operation.
   */
  public function testDeleteAccess(): void {
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(1);
    $account->method('hasPermission')
      ->willReturnMap([
        ['administer utm_dot_codes_marketing_link', FALSE],
        ['delete utm_dot_codes_marketing_link', TRUE],
      ]);

    $this->assertTrue($this->handler->access($this->entity, 'delete', $account));
  }

  /**
   * Test access control for create operation.
   */
  public function testCreateAccess(): void {
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(1);
    $account->method('hasPermission')
      ->willReturnMap([
        ['administer utm_dot_codes_marketing_link', FALSE],
        ['create utm_dot_codes_marketing_link', TRUE],
      ]);

    $this->assertTrue($this->handler->createAccess('utm_dot_codes_marketing_link', $account));
  }

}
