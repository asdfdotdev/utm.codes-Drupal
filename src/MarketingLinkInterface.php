<?php

declare(strict_types=1);

namespace Drupal\utm_dot_codes;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityChangedInterface;
use Drupal\user\EntityOwnerInterface;

/**
 * Provides an interface defining a marketing link entity type.
 */
interface MarketingLinkInterface extends ContentEntityInterface, EntityOwnerInterface, EntityChangedInterface {}
