<?php

/**
 * Read an llms.txt markdown file and parse it back into the structured
 * { title, description, sections } shape used by llm_txt_generate_file().
 *
 * Inverse of llm_txt_generate_file(). Tolerant of blank lines and of bullet
 * links written either as "- [Title](url)" or bare "- url".
 *
 * @param string|null $file_path  Path to read. Defaults to ABSPATH . 'llms.txt'.
 * @return array|false  Parsed data, or false if the file does not exist / is unreadable.
 */
function llm_txt_parse_file( $file_path = null ) {
	if ( null === $file_path ) {
		$file_path = ABSPATH . 'llms.txt';
	}
	if ( ! is_readable( $file_path ) ) {
		return false;
	}

	$contents = file_get_contents( $file_path );
	if ( false === $contents ) {
		return false;
	}

	$lines = preg_split( '/\r\n|\r|\n/', $contents );

	$title       = '';
	$description = '';
	$sections    = array();
	$current     = null; // index of the section currently being filled

	foreach ( $lines as $line ) {
		$trimmed = trim( $line );
		if ( '' === $trimmed ) {
			continue;
		}

		// Section heading -> start a new section. Checked before the single-#
		// heading so "##" isn't swallowed by the top-level heading match.
		if ( preg_match( '/^##\s+(.*)$/', $trimmed, $m ) ) {
			$sections[] = array(
				'title'       => $m[1],
				'description' => '',
				'urls'        => array(),
			);
			$current = count( $sections ) - 1;
			continue;
		}

		// Top-level heading -> site title (first one wins).
		if ( preg_match( '/^#\s+(.*)$/', $trimmed, $m ) ) {
			if ( '' === $title ) {
				$title = $m[1];
			}
			continue;
		}

		// Blockquote -> site description (before any section).
		if ( preg_match( '/^>\s?(.*)$/', $trimmed, $m ) ) {
			if ( null === $current && '' === $description ) {
				$description = $m[1];
			}
			continue;
		}

		// Bullet list item -> a URL on the current section.
		if ( preg_match( '/^-\s+(.*)$/', $trimmed, $m ) ) {
			if ( null === $current ) {
				continue; // a bullet before any section heading: ignore.
			}
			$item = $m[1];
			if ( preg_match( '/^\[(.*?)\]\((.*?)\)$/', $item, $lm ) ) {
				$sections[ $current ]['urls'][] = array( 'title' => $lm[1], 'url' => $lm[2] );
			} else {
				$sections[ $current ]['urls'][] = array( 'title' => '', 'url' => $item );
			}
			continue;
		}

		// Any other non-blank line inside a section -> its description
		// (append, in case it spans lines).
		if ( null !== $current ) {
			$sections[ $current ]['description'] = '' === $sections[ $current ]['description']
				? $trimmed
				: $sections[ $current ]['description'] . "\n" . $trimmed;
		}
	}

	return array(
		'title'       => $title,
		'description' => $description,
		'sections'    => $sections,
	);
}
