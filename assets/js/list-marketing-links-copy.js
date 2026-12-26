/**
 * @file
 * Highlight full link URL when clicking a link in the list for easier copying.
 */

(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.utmDotCodesLinkCopy = {
    attach: function (context) {
      once('utmDotCodesLinkCopy', '.utm-dot-codes-link-copy', context).forEach(function (element) {
        element.addEventListener('pointerdown', function (event) {
          event.preventDefault();
          event.currentTarget.select();
        });
      });
    }
  };

})(Drupal, once);
