<?php

namespace Drupal\utm_dot_codes\Enum;

/**
 * Enumeration of constraint validator field locations.
 */
enum ConstraintValidatorFieldLocation: string {
  case Entity = 'entity';
  case SaveOptions = 'saveoptions';
}
