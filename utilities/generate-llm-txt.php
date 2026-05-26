<?php

/**
 * Build an llm.txt markdown document from the provided content and write it to
 * the WordPress install root (the same directory as wp-config.php).
 *
 * @param string $title       Document title, rendered as the top-level heading.
 * @param string $description  Short description, rendered as a blockquote.
 * @param array  $sections     List of sections. Each section is shaped like:
 *                             array(
 *                               'title'       => 'Section title',
 *                               'description' => 'Optional section description',
 *                               'urls'        => array(
 *                                 array( 'title' => 'Link title', 'url' => 'https://...' ),
 *                                 array( 'title' => 'Link title', 'url' => 'https://...' ),
 *                               ),
 *                             )
 * @return bool  True on success, false if the file could not be written.
 */
function llm_txt_generate_file( $title, $description, $sections = array() ) {
	$lines = array();

	$lines[] = '# ' . $title;
	$lines[] = '';

	if ( ! empty( $description ) ) {
		$lines[] = '> ' . $description;
		$lines[] = '';
	}

	foreach ( $sections as $section ) {
		if ( empty( $section['title'] ) ) {
			continue;
		}

		$lines[] = '## ' . $section['title'];
		$lines[] = '';

		if ( ! empty( $section['description'] ) ) {
			$lines[] = $section['description'];
			$lines[] = '';
		}

		$urls = isset( $section['urls'] ) ? $section['urls'] : array();
		foreach ( $urls as $url ) {
			// Tolerate the legacy plain-string shape alongside the new
			// { title, url } object.
			if ( is_string( $url ) ) {
				$url = array( 'title' => '', 'url' => $url );
			}

			$href = isset( $url['url'] ) ? $url['url'] : '';
			if ( empty( $href ) ) {
				continue;
			}

			$title = isset( $url['title'] ) ? $url['title'] : '';
			if ( '' !== $title ) {
				// Strip brackets so a bracketed title can't break the markdown link.
				$title   = str_replace( array( '[', ']' ), '', $title );
				$lines[] = '- [' . $title . '](' . $href . ')';
			} else {
				$lines[] = '- ' . $href;
			}
		}

		$lines[] = '';
	}

	// ABSPATH is the WordPress install root, where wp-config.php lives.
	$file_path = ABSPATH . 'llms.txt';

	return false !== file_put_contents( $file_path, implode( "\n", $lines ) );
}
