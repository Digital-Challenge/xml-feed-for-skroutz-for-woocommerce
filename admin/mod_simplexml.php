<?php

class Dicha_SimpleXMLElement_Extension extends SimpleXMLElement {

	/**
	 * Adds CDATA text in a node.
	 *
	 * @param string $cdata_text The CDATA value to add.
	 */
	private function addCData( $cdata_text ) {
		$node = dom_import_simplexml( $this );
		$no   = $node->ownerDocument;
		$node->appendChild( $no->createCDATASection( $cdata_text ) );
	}

	/**
	 * Creates a child with a CDATA value.
	 *
	 * @param string $name       The name of the child element to add.
	 * @param string $cdata_text The CDATA value of the child element.
	 */
	public function addChildCData( $name, $cdata_text ) {
		$child = $this->addChild( $name );
		$child->addCData( $cdata_text );
	}

	/**
	 * Adds SimpleXMLElement code into a SimpleXMLElement.
	 *
	 * @param SimpleXMLElement $append The element to append.
	 */
	public function appendXML( $append ) {
		if ( $append ) {
			if ( strlen( trim( (string) $append ) ) == 0 ) {
				$xml = $this->addChild( $append->getName() );
				foreach ( $append->children() as $child ) {
					$xml->appendXML( $child );
				}
			} else {
				$xml = $this->addChild( $append->getName(), (string) $append );
			}
			foreach ( $append->attributes() as $n => $v ) {
				$xml->addAttribute( $n, $v );
			}
		}
	}
}
