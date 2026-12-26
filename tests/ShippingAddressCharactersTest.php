<?php

declare( strict_types=1 );

namespace Casoware\CommerceComponents\Tests;

use Casoware\CommerceComponents\ModuleRegistry;
use Casoware\CommerceComponents\Modules\ShippingAddressCharacters\CharacterMatcher;
use Casoware\CommerceComponents\Modules\ShippingAddressCharacters\Module;
use Casoware\CommerceComponents\Settings\Settings;
use PHPUnit\Framework\TestCase;

final class ShippingAddressCharactersTest extends TestCase {
	private const HOOK = 'woocommerce_blocks_validate_location_address_fields';

	private const ADDRESS = array(
		'first_name' => 'Alex',
		'last_name'  => 'Example',
		'company'    => '',
		'address_1'  => '200 Sample Avenue',
		'address_2'  => '',
		'city'       => 'Springfield',
		'state'      => 'NY',
		'postcode'   => '13202',
		'country'    => 'US',
		'phone'      => '555-0100',
	);

	protected function setUp(): void {
		$GLOBALS['cwcomp_test_actions']                 = array();
		$GLOBALS['cwcomp_test_chosen_shipping_methods'] = array( 'flat_rate' );
	}

	/**
	 * @dataProvider text_provider
	 */
	public function test_character_matching( string $text, bool $by_default, bool $with_accents ): void {
		$matcher = new CharacterMatcher();

		$this->assertSame( $by_default, $matcher->is_printable( $text, false, false ) );
		$this->assertSame( $with_accents, $matcher->is_printable( $text, true, false ) );
	}

	/**
	 * @dataProvider curly_quote_provider
	 */
	public function test_curly_quotes_are_a_separate_choice( string $text, bool $allowed ): void {
		$matcher = new CharacterMatcher();

		$this->assertSame( $allowed, $matcher->is_printable( $text, false, true ) );
		$this->assertFalse( $matcher->is_printable( $text, false, false ) );
		$this->assertFalse( $matcher->is_printable( $text, true, false ) );
	}

	/**
	 * @return array<string, array{string, bool}>
	 */
	public static function curly_quote_provider(): array {
		return array(
			'curly apostrophe'        => array( 'O’Neil', true ),
			'curly single quotes'     => array( '‘Rose Cottage’', true ),
			'curly double quotes'     => array( '“Rose Cottage”', true ),
			'low quote'               => array( '„Rose Cottage“', false ),
			'prime'                   => array( '12′', false ),
			'modifier apostrophe'     => array( "O\u{02BC}Neil", false ),
			'long dash'               => array( '12—14', false ),
			'ellipsis'                => array( 'Rear…', false ),
			'curly quote and Chinese' => array( '北京’', false ),
			'curly quote, bad UTF-8'  => array( "O’Neil\xC3", false ),
		);
	}

	/**
	 * @return array<string, array{string, bool, bool}>
	 */
	public static function text_provider(): array {
		return array(
			'empty'               => array( '', true, true ),
			'letters and digits'  => array( '200 Sample Avenue', true, true ),
			'address punctuation' => array( 'Apt. #4-B, 1/2 (rear) & Co: O\'Neil; "A" + C @ D! %', true, true ),
			'Latin-1 letters'     => array( 'José Muñoz, Straße 3º', false, true ),
			'Latin Extended-A'    => array( 'Łódź', false, true ),
			'Latin Extended-B'    => array( 'Târgu Mureș', false, true ),
			'multiplication sign' => array( '10×20', false, false ),
			'decomposed accent'   => array( "Jose\u{0301}", false, false ),
			'Chinese'             => array( '北京市', false, false ),
			'Japanese'            => array( 'とうきょう', false, false ),
			'Korean'              => array( '서울', false, false ),
			'Cyrillic'            => array( 'Москва', false, false ),
			'Cyrillic look-alike' => array( "\u{0410}lex", false, false ),
			'Arabic'              => array( 'دبي', false, false ),
			'Hebrew'              => array( 'חיפה', false, false ),
			'Thai'                => array( 'กรุงเทพ', false, false ),
			'emoji'               => array( 'Home 🏠', false, false ),
			'full-width digits'   => array( '１２３', false, false ),
			'zero-width space'    => array( "Spring\u{200B}field", false, false ),
			'bidirectional mark'  => array( "Springfield\u{200E}", false, false ),
			'non-breaking space'  => array( "200\u{00A0}Sample", false, false ),
			'control character'   => array( "Spring\x07field", false, false ),
			'trailing line break' => array( "Springfield\n", false, false ),
			'angle brackets'      => array( '<b>', false, false ),
			'invalid UTF-8'       => array( "Spring\xC3field", false, false ),
		);
	}

	public function test_module_is_opt_in_with_its_defaults(): void {
		$module = new Module();
		$values = ( new Settings( array( $module ), array(), array() ) )->module_settings( Module::ID );

		$this->assertFalse( $module->default_enabled() );
		$this->assertFalse( $values['allow_accented_latin'] );
		$this->assertTrue( $values['allow_curly_quotes'] );
		$this->assertSame( Module::DEFAULT_ERROR_MESSAGE, $values['error_message'] );
	}

	public function test_settings_are_sanitized(): void {
		$values = $this->settings(
			array(
				'allow_accented_latin' => '1',
				'allow_curly_quotes'   => '0',
				'error_message'        => " <b>Latin letters only.</b>\n",
			)
		)->module_settings( Module::ID );

		$this->assertTrue( $values['allow_accented_latin'] );
		$this->assertFalse( $values['allow_curly_quotes'] );
		$this->assertSame( 'Latin letters only.', $values['error_message'] );
		$this->assertSame(
			Module::DEFAULT_ERROR_MESSAGE,
			$this->settings( array( 'error_message' => '  ' ) )->module_settings( Module::ID )['error_message']
		);
	}

	public function test_disabled_module_registers_no_hooks(): void {
		$module   = new Module();
		$registry = new ModuleRegistry();
		$registry->register( $module );
		$registry->boot_enabled( new Settings( array( $module ), array(), array() ) );

		$this->assertSame( array(), $GLOBALS['cwcomp_test_actions'] );
	}

	public function test_enabled_module_uses_the_address_validation_hook(): void {
		( new Module() )->boot( $this->settings() );

		$this->assertSame( array( self::HOOK, 'woocommerce_blocks_enqueue_checkout_block_scripts_after' ), array_keys( $GLOBALS['cwcomp_test_actions'] ) );
		$this->assertSame( 3, $GLOBALS['cwcomp_test_actions'][ self::HOOK ][0]['accepted_args'] );
	}

	public function test_printable_address_passes(): void {
		$this->assertSame( array(), $this->validate( array() )->errors );
	}

	public function test_every_field_at_fault_is_named_with_its_checkout_label(): void {
		$errors = $this->validate(
			array(
				'first_name' => 'Алекс',
				'city'       => '北京市',
				'postcode'   => '１３２０２',
			)
		);

		$this->assertSame(
			Module::DEFAULT_ERROR_MESSAGE . ' Please check: First name (А, л, е, к, с), City (北, 京, 市), ZIP Code (１, ３, ２, ０).',
			$errors->get_error_message( Module::ERROR_CODE )
		);
	}

	public function test_configured_message_is_used(): void {
		$errors = $this->validate( array( 'city' => 'Łódź' ), array( 'error_message' => 'Latin letters only.' ) );

		$this->assertSame( 'Latin letters only. Please check: City (Ł, ó, ź).', $errors->get_error_message( Module::ERROR_CODE ) );
	}

	public function test_accented_letters_follow_the_setting(): void {
		$this->assertNotSame( array(), $this->validate( array( 'last_name' => 'Muñoz' ) )->errors );
		$this->assertSame( array(), $this->validate( array( 'last_name' => 'Muñoz' ), array( 'allow_accented_latin' => true ) )->errors );
	}

	public function test_curly_quotes_follow_the_setting(): void {
		$address = array(
			'last_name' => 'O’Neil',
			'address_2' => '“Rear” unit',
		);

		$this->assertSame( array(), $this->validate( $address )->errors );
		$this->assertStringContainsString(
			'Please check: Last name (’), Apartment, suite, etc. (“, ”).',
			$this->validate( $address, array( 'allow_curly_quotes' => false ) )->get_error_message( Module::ERROR_CODE )
		);
	}

	public function test_state_is_checked_only_when_it_is_free_text(): void {
		$state = array( 'state' => 'Höfuðborgarsvæði' );

		$this->assertSame( array(), $this->validate( $state )->errors );
		$this->assertNotSame( array(), $this->validate( $state + array( 'country' => 'IS' ) )->errors );
	}

	public function test_other_fields_and_the_billing_address_are_not_checked(): void {
		$this->assertSame(
			array(),
			$this->validate(
				array(
					'phone'        => '٠١٢',
					'example/note' => 'Привет',
				)
			)->errors
		);
		$this->assertSame( array(), $this->validate( array( 'city' => '北京市' ), array(), 'billing' )->errors );
	}

	public function test_local_pickup_orders_are_not_checked(): void {
		$GLOBALS['cwcomp_test_chosen_shipping_methods'] = array( 'pickup_location' );
		$this->assertSame( array(), $this->validate( array( 'city' => '北京市' ) )->errors );

		$GLOBALS['cwcomp_test_chosen_shipping_methods'] = array( 'pickup_location', 'flat_rate' );
		$this->assertNotSame( array(), $this->validate( array( 'city' => '北京市' ) )->errors );
	}

	/**
	 * @param array<string, mixed> $address
	 * @param array<string, mixed> $values
	 */
	private function validate( array $address, array $values = array(), string $group = 'shipping' ): \WP_Error {
		$module = new Module();
		$errors = new \WP_Error();
		$module->boot( $this->settings( $values ) );
		$module->validate_address( $errors, $address + self::ADDRESS, $group );

		return $errors;
	}

	/**
	 * @param array<string, mixed> $values
	 */
	private function settings( array $values = array() ): Settings {
		return new Settings( array( new Module() ), array( 'settings' => array( Module::ID => $values ) ), array() );
	}
}
