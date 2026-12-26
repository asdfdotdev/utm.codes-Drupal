<?php

namespace Drupal\utm_dot_codes\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\utm_dot_codes\Enum\ConstraintValidatorFieldLocation;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Conditionally require a field based on parent field state.
 */
#[Constraint(
  id: 'utm_dot_codes_conditional_required',
  label: new TranslatableMarkup('Conditionally require a field based on parent field state.', [], ['context' => 'Validation']),
  type: 'string'
)]
class ConditionalRequiredConstraint extends SymfonyConstraint {

  /**
   * The validation violation message.
   */
  public string $message = '%dependent_field is totally required.';

  /**
   * Constructs a ConditionalRequiredConstraint using constructor promotion.
   */
  #[HasNamedArguments]
  public function __construct(
    public ConstraintValidatorFieldLocation $parentFieldLocation = ConstraintValidatorFieldLocation::Entity,
    public string $parentField = '',
    public string $dependentField = '',
    public mixed $requiredValue = '',
    public bool $requiredIfParentMissing = TRUE,
    ?array $groups = NULL,
    mixed $payload = NULL,
  ) {
    parent::__construct(NULL, $groups, $payload);
  }

}
