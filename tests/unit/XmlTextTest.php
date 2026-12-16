<?php
/**
 * Tests for Dicha_Skroutz_Feed_Xml_Text, the one cleaner of text that goes into the feed XML.
 */

class XmlTextTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Kind: regression. U+FFFE, U+FFFF and an invalid UTF-8 byte are dropped and the rest is kept (F-UP-016-03).
	 */
	public function test_forbidden_characters_and_invalid_bytes_do_not_lose_the_value(): void {
		$this->assertSame( 'a b c', Dicha_Skroutz_Feed_Xml_Text::clean( "a\u{FFFF}b\u{FFFE}c" ) );
		$this->assertSame( 'Βαμβάκι', Dicha_Skroutz_Feed_Xml_Text::clean( "Βαμβ\xFF\xFEάκι" ) );
		$this->assertSame( 'a b', Dicha_Skroutz_Feed_Xml_Text::clean( "a\xC3\u{FFFF}b" ) );
		$this->assertSame( 'x y', Dicha_Skroutz_Feed_Xml_Text::clean( "x\x01y\x7F" ) );
	}

	/**
	 * Kind: regression. A normal Greek string, with tab, LF and CR, comes out as before, trimmed.
	 */
	public function test_a_normal_string_is_unchanged(): void {
		$this->assertSame( "Άμεσα διαθέσιμο\t\n\r😀 €", Dicha_Skroutz_Feed_Xml_Text::clean( "  Άμεσα διαθέσιμο\t\n\r😀 €\n" ) );
		$this->assertSame( '', Dicha_Skroutz_Feed_Xml_Text::clean( null ) );
	}
}
