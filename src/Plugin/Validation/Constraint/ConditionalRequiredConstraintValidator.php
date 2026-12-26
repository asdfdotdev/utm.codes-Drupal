<?php

namespace Drupal\utm_dot_codes\Plugin\Validation\Constraint;

use Drupal\utm_dot_codes\Entity\MarketingLink;
use Drupal\utm_dot_codes\Enum\ConstraintValidatorFieldLocation;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Conditional required constraint validator.
 *
 * Validates a selected entity field (dependent field) to determine if it
 * should be required based on the value of another field (parent field).
 *
 * Validation is only applied if all values are set for the constraint,
 * including:
 * - Parent Field
 * - Parent Field Location (Entity/SaveOptions)
 * - Dependent Field (Must be entity field)
 * - Parent Field Required Value (value that makes dependent required)
 * - Require if Parent Field Missing (boolean)
 *
 * Scenario Example:
 * - Parent exists and value matches = Dependent Required
 * - Parent exists and value does NOT match = Dependent NOT Required
 * - Parent missing and require if missing TRUE = Dependent Required
 * - Parent missing and require if missing FALSE = Dependent NOT Required
 *
 * Usage:
 * - See utm_source base field definition on MarketingLink object.
 */
class ConditionalRequiredConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  #[\Override]
  public function validate(mixed $field_item, Constraint $constraint): void {
    /** @var \Drupal\utm_dot_codes\Plugin\Validation\Constraint\ConditionalRequiredConstraint $constraint */

    $isRequired = FALSE;

    if (
      empty($constraint->parentField) ||
      $constraint->parentFieldLocation !== ConstraintValidatorFieldLocation::SaveOptions ||
      empty($constraint->dependentField) ||
      !isset($constraint->requiredValue) ||
      !$constraint->requiredIfParentMissing
    ) {
      return;
    }
    elseif (!isset($field_item) || !method_exists($field_item, 'getEntity')) {
      return;
    }

    $marketingLink = $field_item->getEntity();

    if (
      !$marketingLink ||
      !$this->hasContraintField($marketingLink, ConstraintValidatorFieldLocation::Entity, $constraint->dependentField)
    ) {
      return;
    }

    $hasParentField = $this->hasContraintField($marketingLink, $constraint->parentFieldLocation, $constraint->parentField);

    if (!$hasParentField && $constraint->requiredIfParentMissing) {
      $isRequired = TRUE;
    }
    elseif ($hasParentField) {
      $requiredValue = $constraint->requiredValue;

      if (
        $this->getConstraintFieldValue($marketingLink, $constraint->parentFieldLocation, $constraint->parentField)
        === $requiredValue
      ) {
        $isRequired = TRUE;
      }
    }

    $dependentFieldValue = $this->getConstraintFieldValue($marketingLink, ConstraintValidatorFieldLocation::Entity, $constraint->dependentField);

    if ($isRequired && empty($dependentFieldValue)) {
      $dependentFieldLabel = $marketingLink->get($constraint->dependentField)->getFieldDefinition()->getLabel();

      $this->context->buildViolation($constraint->message)
        ->setParameter('%dependent_field', (string) $dependentFieldLabel)
        ->addViolation();
    }
  }

  /**
   * Determine if constraint field exists.
   *
   * @param \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink
   *   The marketing link entity being validated.
   * @param \Drupal\utm_dot_codes\Enum\ConstraintValidatorFieldLocation $constraintValidatorFieldLocation
   *   Location of the constraint field being checked.
   * @param string $field_name
   *   Name of the constraint field being checked.
   *
   * @return bool
   *   True if field exists, otherwise False
   */
  protected function hasContraintField(
    MarketingLink $marketingLink,
    ConstraintValidatorFieldLocation $constraintValidatorFieldLocation,
    string $field_name,
  ): bool {
    $hasField = FALSE;

    if ($constraintValidatorFieldLocation === ConstraintValidatorFieldLocation::Entity) {
      $hasField = $marketingLink->hasField($field_name);
    }
    elseif ($constraintValidatorFieldLocation === ConstraintValidatorFieldLocation::SaveOptions) {
      $hasField = array_key_exists($field_name, $marketingLink->getSaveOptions());
    }

    return $hasField;
  }

  /**
   * Get value for a constraint field.
   *
   * @param \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink
   *   The marketing link entity being validated.
   * @param \Drupal\utm_dot_codes\Enum\ConstraintValidatorFieldLocation $constraintValidatorFieldLocation
   *   Location of the constraint field being checked.
   * @param string $field_name
   *   Name of the constraint field being checked.
   *
   * @return mixed
   *   The constraint field value.
   */
  protected function getConstraintFieldValue(
    MarketingLink $marketingLink,
    ConstraintValidatorFieldLocation $constraintValidatorFieldLocation,
    string $field_name,
  ): mixed {
    $value = NULL;

    if ($constraintValidatorFieldLocation === ConstraintValidatorFieldLocation::Entity) {
      $value = $marketingLink->get($field_name)->getString();
    }
    elseif ($constraintValidatorFieldLocation === ConstraintValidatorFieldLocation::SaveOptions) {
      $value = $marketingLink->getSaveOptions()[$field_name];
    }

    return $value;
  }

}
