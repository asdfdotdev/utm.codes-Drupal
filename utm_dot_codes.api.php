<?php

/**
 * @file
 * Hooks provided by utm_dot_codes.
 */

/**
 * Alter a utm parameter value when saving before enabled filters are applied.
 *
 * @param string $param_value
 *   The current parameter value.
 * @param \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink
 *   The marketing link object.
 * @param string $param_name
 *   The name of the parameter being updated.
 *
 * @ingroup utm_dot_codes_hooks
 */
function hook_utm_dot_codes_param_value_pre_filter_alter(string &$param_value, \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink, string $param_name) {
}

/**
 * Alter a utm parameter value when saving after enabled filters are applied.
 *
 * @param string $param_value
 *   The current parameter value.
 * @param \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink
 *   The marketing link object.
 * @param string $param_name
 *   The name of the parameter being updated.
 *
 * @ingroup utm_dot_codes_hooks
 */
function hook_utm_dot_codes_param_value_post_filter_alter(string &$param_value, \Drupal\utm_dot_codes\Entity\MarketingLink $marketingLink, string $param_name) {
}
