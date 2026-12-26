<?php

declare(strict_types=1);

namespace Drupal\utm_dot_codes;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Defines the access control handler for the marketing link entity type.
 */
final class MarketingLinkAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  #[\Override]
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResult {
    if ($operation !== 'view' && $account->hasPermission('administer utm_dot_codes_marketing_link')) {
      return AccessResult::allowed();
    }

    return match($operation) {
      'view' => AccessResult::forbidden('View operation is not allowed for this entity.'),
      'update' => AccessResult::allowedIfHasPermission($account, 'edit utm_dot_codes_marketing_link'),
      'delete' => AccessResult::allowedIfHasPermission($account, 'delete utm_dot_codes_marketing_link'),
      default => AccessResult::neutral(),
    };
  }

  /**
   * {@inheritdoc}
   */
  #[\Override]
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL): AccessResult {
    return AccessResult::allowedIfHasPermissions(
      $account,
      ['create utm_dot_codes_marketing_link', 'administer utm_dot_codes_marketing_link'], 'OR'
    );
  }

}
