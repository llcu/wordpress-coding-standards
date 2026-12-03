<?php // error
/*
 * Annotations cannot carry a trailing marker comment, so the markers sit
 * where the sniff reports: line 1 for the bare ignore, the next line of code
 * for an annotation on its own line. A trailing annotation takes its marker
 * from the line above, written as error-below after two slashes.
 */

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped when the buffer is filled.
echo $html;

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo $html; // error

// error-below
echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped --

/** phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Docblock form. */
echo $html;

// phpcs:ignore
echo $html;

/* phpcs:disable Generic.Commenting.Todo */
$todo = true; // error
// phpcs:enable

// phpcs:disable WordPress.Security.EscapeOutput -- Legacy template, tracked in LLCU-12.
echo $html;
// phpcs:enable
