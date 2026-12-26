/**
 * @file
 * Increase the height of the notes input for links with longer notes.
 */

(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.utmDotCodesNotesHeight = {
    attach: function (context) {
      once('utmDotCodesNotesHeight', '.utm-dot-codes-size-to-content', context).forEach(function (element) {
        element.querySelectorAll('textarea').forEach(function (textarea) {
          if (textarea.offsetHeight < textarea.scrollHeight) {
            textarea.style.height = textarea.scrollHeight + 'px';
          }
        });
      });
    }
  };

})(Drupal, once);
