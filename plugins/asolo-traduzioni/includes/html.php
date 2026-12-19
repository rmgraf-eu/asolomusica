<?php
/**
 * Traduzione della pagina HTML in uscita (solo per gli indirizzi /en/).
 * Il testo viene diviso in blocchi (paragrafi, titoli, voci di elenco, celle…)
 * e ogni blocco viene tradotto intero, con i suoi grassetti e link.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'template_redirect', function () {
	if ( ! at_is_en() || is_admin() || is_feed() || wp_doing_ajax() ) return;
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;
	// Senza chiave le pagine /en/ restano in italiano: non vanno messe in cache.
	if ( ! at_key() ) nocache_headers();
	ob_start( 'at_ob_callback' );
}, 0 );

function at_ob_callback( $html ) {
	if ( '' === trim( $html ) ) return $html;
	foreach ( headers_list() as $h ) {
		if ( 0 === stripos( $h, 'content-type:' ) && false === stripos( $h, 'text/html' ) ) return $html;
	}
	try {
		$out = at_translate_html( $html );
		return $out ? $out : $html;
	} catch ( \Throwable $e ) {
		return $html; // in caso di problemi meglio la pagina in italiano che una pagina rotta
	}
}

/** Elementi che contengono altri blocchi: non si traducono interi. */
function at_block_tags() {
	static $t = null;
	if ( null === $t ) {
		$t = array_flip( array( 'address', 'article', 'aside', 'blockquote', 'body', 'dd', 'details', 'dialog', 'div', 'dl', 'dt', 'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'pre', 'section', 'table', 'tbody', 'thead', 'tfoot', 'tr', 'td', 'th', 'ul', 'select', 'option', 'summary', 'html', 'head', 'title', 'label', 'button', 'textarea', 'iframe', 'video', 'audio', 'picture', 'canvas', 'br' ) );
	}
	return $t;
}

function at_skip_tags() {
	return array_flip( array( 'script', 'style', 'noscript', 'code', 'pre', 'svg', 'textarea', 'iframe', 'template', 'select', 'kbd', 'samp', 'var', 'math', 'head' ) );
}

/** Contiene testo da tradurre (almeno una lettera)? */
function at_has_words( $s ) {
	return (bool) preg_match( '/\p{L}{2,}/u', html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES, 'UTF-8' ) );
}

function at_skip_el( DOMElement $el ) {
	static $skip = null;
	if ( null === $skip ) $skip = at_skip_tags();
	if ( isset( $skip[ strtolower( $el->nodeName ) ] ) ) return true;
	if ( 'no' === $el->getAttribute( 'translate' ) || $el->hasAttribute( 'data-at-keep' ) ) return true;
	$cls = ' ' . $el->getAttribute( 'class' ) . ' ';
	if ( false !== strpos( $cls, ' notranslate ' ) ) return true;
	if ( 'wpadminbar' === $el->getAttribute( 'id' ) ) return true;
	return false;
}

/** Ha discendenti "di blocco" (o da saltare)? */
function at_has_block_child( DOMElement $el ) {
	static $blocks = null;
	if ( null === $blocks ) $blocks = at_block_tags();
	foreach ( $el->getElementsByTagName( '*' ) as $d ) {
		$n = strtolower( $d->nodeName );
		if ( isset( $blocks[ $n ] ) && 'br' !== $n ) return true;
		if ( at_skip_el( $d ) ) return true;
	}
	return false;
}

/**
 * Righe fatte di "celle" affiancate senza testo tra loro (es. <li><b>Etichetta</b><span>Valore</span></li>):
 * ogni parte si traduce da sola, altrimenti DeepL sposta le parole da una cella all'altra.
 */
function at_is_cells( DOMElement $el ) {
	$elements = 0;
	foreach ( $el->childNodes as $c ) {
		if ( $c instanceof DOMText ) {
			if ( '' !== trim( $c->nodeValue ) ) return false;
		} elseif ( $c instanceof DOMElement ) {
			if ( 'br' === strtolower( $c->nodeName ) ) return false;
			$elements++;
		}
	}
	return $elements >= 2;
}

function at_inner_html( DOMElement $el ) {
	$h = '';
	foreach ( $el->childNodes as $c ) $h .= $el->ownerDocument->saveHTML( $c );
	return $h;
}

function at_set_inner_html( DOMElement $el, $html ) {
	$tmp = new DOMDocument();
	libxml_use_internal_errors( true );
	$tmp->loadHTML( '<?xml encoding="UTF-8"><div id="at-tmp">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	$wrap = $tmp->getElementById( 'at-tmp' );
	if ( ! $wrap ) {
		foreach ( $tmp->getElementsByTagName( 'div' ) as $d ) { if ( 'at-tmp' === $d->getAttribute( 'id' ) ) { $wrap = $d; break; } }
	}
	if ( ! $wrap ) return;
	while ( $el->firstChild ) $el->removeChild( $el->firstChild );
	foreach ( iterator_to_array( $wrap->childNodes ) as $c ) $el->appendChild( $el->ownerDocument->importNode( $c, true ) );
}

/**
 * Raccoglie i pezzi da tradurre.
 * $units: array di [ 'type' => 'html'|'text'|'attr', 'node' => ..., 'attr' => ..., 'src' => ..., 'pre' => ..., 'post' => ... ]
 */
function at_collect( DOMNode $node, array &$units ) {
	if ( $node instanceof DOMElement ) {
		if ( at_skip_el( $node ) ) return;
		at_collect_attrs( $node, $units );
		$name = strtolower( $node->nodeName );
		if ( 'html' !== $name && 'body' !== $name && ! at_has_block_child( $node ) && ! at_is_cells( $node ) ) {
			$inner = at_inner_html( $node );
			// I discendenti hanno attributi (alt, title, value…) da tradurre anche loro.
			foreach ( $node->getElementsByTagName( '*' ) as $d ) at_collect_attrs( $d, $units );
			if ( at_has_words( $inner ) ) {
				$units[] = array( 'type' => 'html', 'node' => $node, 'src' => trim( $inner ) );
			}
			return;
		}
		foreach ( iterator_to_array( $node->childNodes ) as $c ) at_collect( $c, $units );
		return;
	}
	if ( $node instanceof DOMText && ! ( $node instanceof DOMCdataSection ) ) {
		$v = $node->nodeValue;
		if ( at_has_words( $v ) ) {
			preg_match( '/^(\s*)(.*?)(\s*)$/su', $v, $m );
			$units[] = array( 'type' => 'text', 'node' => $node, 'src' => esc_html( $m[2] ), 'pre' => $m[1], 'post' => $m[3] );
		}
	}
}

function at_collect_attrs( DOMElement $el, array &$units ) {
	foreach ( array( 'alt', 'title', 'placeholder', 'aria-label' ) as $a ) {
		if ( $el->hasAttribute( $a ) && at_has_words( $el->getAttribute( $a ) ) ) {
			$units[] = array( 'type' => 'attr', 'node' => $el, 'attr' => $a, 'src' => esc_html( $el->getAttribute( $a ) ) );
		}
	}
	$name = strtolower( $el->nodeName );
	if ( 'input' === $name && in_array( strtolower( $el->getAttribute( 'type' ) ), array( 'submit', 'button' ), true ) && at_has_words( $el->getAttribute( 'value' ) ) ) {
		$units[] = array( 'type' => 'attr', 'node' => $el, 'attr' => 'value', 'src' => esc_html( $el->getAttribute( 'value' ) ) );
	}
	if ( 'meta' === $name ) {
		$key = strtolower( $el->getAttribute( 'name' ) . $el->getAttribute( 'property' ) );
		if ( in_array( $key, array( 'description', 'og:title', 'og:description', 'twitter:title', 'twitter:description' ), true ) && at_has_words( $el->getAttribute( 'content' ) ) ) {
			$units[] = array( 'type' => 'attr', 'node' => $el, 'attr' => 'content', 'src' => esc_html( $el->getAttribute( 'content' ) ) );
		}
	}
}

/** Link interni → versione /en/. */
function at_rewrite_links( DOMDocument $dom ) {
	$home = untrailingslashit( get_option( 'home' ) );
	$host = wp_parse_url( $home, PHP_URL_HOST );
	foreach ( array( 'a' => 'href', 'form' => 'action' ) as $tag => $attr ) {
		foreach ( $dom->getElementsByTagName( $tag ) as $el ) {
			if ( $el->hasAttribute( 'data-at-keep' ) || ( $el->parentNode instanceof DOMElement && $el->parentNode->hasAttribute( 'data-at-keep' ) ) ) continue;
			$u = trim( $el->getAttribute( $attr ) );
			if ( '' === $u || '#' === $u[0] || preg_match( '#^(mailto|tel|javascript|data):#i', $u ) ) continue;
			if ( '/' === $u[0] && '/' !== ( $u[1] ?? '' ) ) $u = $home . $u;
			$uh = wp_parse_url( $u, PHP_URL_HOST );
			if ( ! $uh || strcasecmp( $uh, $host ) ) continue;
			$path = (string) wp_parse_url( $u, PHP_URL_PATH );
			if ( preg_match( '#/(wp-admin|wp-login|wp-content|wp-includes|wp-json|feed)(/|$)|\.[a-z0-9]{2,5}$#i', $path ) ) continue;
			$el->setAttribute( $attr, at_url( $u, 'en' ) );
		}
	}
}

/** Traduce l'intera pagina (o un frammento HTML). */
function at_translate_html( $html ) {
	$is_doc  = false !== stripos( substr( $html, 0, 2000 ), '<html' );
	$doctype = '';
	if ( $is_doc && preg_match( '/^\s*<!DOCTYPE[^>]*>/i', $html, $m ) ) $doctype = trim( $m[0] ) . "\n";

	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	if ( $is_doc ) {
		$dom->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_HTML_NODEFDTD );
	} else {
		$dom->loadHTML( '<?xml encoding="UTF-8"><html><body><div id="at-frag">' . $html . '</div></body></html>', LIBXML_HTML_NODEFDTD );
	}
	libxml_clear_errors();
	$dom->encoding = 'UTF-8';

	$units = array();
	// Titolo della pagina e meta.
	foreach ( $dom->getElementsByTagName( 'title' ) as $t ) {
		if ( at_has_words( $t->textContent ) ) $units[] = array( 'type' => 'text', 'node' => $t->firstChild, 'src' => esc_html( trim( $t->textContent ) ), 'pre' => '', 'post' => '' );
	}
	foreach ( $dom->getElementsByTagName( 'meta' ) as $m ) at_collect_attrs( $m, $units );
	$body = $dom->getElementsByTagName( 'body' )->item( 0 );
	if ( $body ) at_collect( $body, $units );

	// Traduzioni (archivio + DeepL per le mancanti).
	$texts = array();
	foreach ( $units as $i => $u ) {
		if ( '' === trim( $u['src'] ) ) continue;
		$units[ $i ]['hash'] = at_hash( $u['src'] );
		$texts[ $units[ $i ]['hash'] ] = $u['src'];
	}
	$tr = at_translate_many( $texts, (bool) at_opt( 'live', 1 ) );
	// Traduzione incompleta (limite, errore): la pagina non va messa in cache.
	if ( count( $tr ) < count( $texts ) && ! headers_sent() ) {
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
	}

	foreach ( $units as $u ) {
		if ( empty( $u['hash'] ) || ! isset( $tr[ $u['hash'] ] ) ) continue;
		$t = $tr[ $u['hash'] ];
		switch ( $u['type'] ) {
			case 'html':
				at_set_inner_html( $u['node'], $t );
				break;
			case 'text':
				if ( $u['node'] ) $u['node']->nodeValue = $u['pre'] . html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) . $u['post'];
				break;
			case 'attr':
				$u['node']->setAttribute( $u['attr'], html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) );
				break;
		}
	}

	// Gli attributi dentro i blocchi appena sostituiti (alt, title, value…).
	$inner_units = array();
	foreach ( $units as $u ) {
		if ( 'html' !== $u['type'] || empty( $u['hash'] ) || ! isset( $tr[ $u['hash'] ] ) ) continue;
		foreach ( $u['node']->getElementsByTagName( '*' ) as $d ) at_collect_attrs( $d, $inner_units );
	}
	if ( $inner_units ) {
		$texts2 = array();
		foreach ( $inner_units as $i => $u ) {
			$inner_units[ $i ]['hash'] = at_hash( $u['src'] );
			$texts2[ $inner_units[ $i ]['hash'] ] = $u['src'];
		}
		$tr2 = at_translate_many( $texts2, (bool) at_opt( 'live', 1 ) );
		foreach ( $inner_units as $u ) {
			if ( isset( $tr2[ $u['hash'] ] ) ) $u['node']->setAttribute( $u['attr'], html_entity_decode( wp_strip_all_tags( $tr2[ $u['hash'] ] ), ENT_QUOTES, 'UTF-8' ) );
		}
	}

	at_rewrite_links( $dom );

	if ( ! $is_doc ) {
		$frag = $dom->getElementById( 'at-frag' );
		return $frag ? at_inner_html( $frag ) : '';
	}
	return $doctype . $dom->saveHTML( $dom->documentElement );
}
