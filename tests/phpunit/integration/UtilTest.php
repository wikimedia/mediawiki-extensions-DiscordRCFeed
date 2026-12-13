<?php

namespace MediaWiki\Extension\DiscordRCFeed\Tests\Integration;

use MediaWiki\Extension\DiscordRCFeed\Util;
use MediaWiki\Language\Language;
use MediaWiki\MainConfigNames;
use MediaWikiIntegrationTestCase;
use MessageCache;
use RequestContext;

/**
 * @group DiscordRCFeed
 *
 * @covers \MediaWiki\Extension\DiscordRCFeed\Util
 */
class UtilTest extends MediaWikiIntegrationTestCase {

	public static function providerUrls(): array {
		return [
			[
				true,
				'/index.php/Title',
			],
			[
				true,
				'/index.php/Title',
				'https://example.com',
			],
			[
				true,
				'https://example.com/index.php/Title',
				'https://example.com',
			],
			[
				false,
				'https://example.com/index.php',
				'http://example.com',
			],
			[
				false,
				'https://example.com/index.php',
				'https://foo.com',
			],
		];
	}

	/**
	 * @dataProvider providerUrls
	 * @covers \MediaWiki\Extension\DiscordRCFeed\Util::urlIsLocal
	 */
	public function testUrlIsLocal( $expected, $url, $server = '', $message = '' ) {
		if ( $server ) {
			$this->overrideConfigValue( MainConfigNames::Server, $server );
		}
		$services = $this->getServiceContainer();
		$this->assertEquals(
			$expected,
			Util::urlIsLocal(
				$services->getUrlUtils(),
				$services->getMainConfig()->get( MainConfigNames::Server ),
				$url
			),
			$message
		);
	}

	/**
	 * @covers \MediaWiki\Extension\DiscordRCFeed\Util::escapeColons
	 */
	public function testEscapeColons() {
		$this->assertSame( '2001\:db8\:100\:1', Util::escapeColons( '2001:db8:100:1' ) );
		$this->assertSame( 'Foo', Util::escapeColons( 'Foo' ) );
	}

	/**
	 * @covers \MediaWiki\Extension\DiscordRCFeed\Util::getContentLanguageContext
	 */
	public function testGetContentLanguageContext() {
		$this->setContentLang( 'en' );
		$main = RequestContext::getMain();
		$main->setLanguage( 'de' );

		$ctx = Util::getContentLanguageContext( $this->getServiceContainer()->getContentLanguage() );
		$this->assertSame( 'en', $ctx->getLanguage()->getCode() );
		$this->assertSame( 'de', $main->getLanguage()->getCode(),
			'should not change the language of the main request context' );
	}

	/**
	 * @covers \MediaWiki\Extension\DiscordRCFeed\Util::msgText
	 */
	public function testConvertUserName() {
		$msgMap = [
			'en' => [
				'test-prefix-block-block' => 'A blocked B.',
			],
			'ko' => [
				'test-prefix-block-block' => 'A가 B를 차단했습니다.',
			],
		];
		$mock = $this->createMock( MessageCache::class );
		$mock->method( 'get' )
			->willReturnCallback(
				static function ( $key, $useDB, $lang ) use ( $msgMap ) {
					if ( $lang instanceof Language ) {
						$lang = $lang->getCode();
					}
					return $msgMap[$lang][$key] ?? false;
				}
			);
		$mock->method( 'transform' )
			->willReturnArgument( 0 );
		$this->setService( 'MessageCache', $mock );

		$msg = Util::msgText( 'test-prefix-block-block' );
		$this->assertNotEmpty( $msg, 'should return not empty value when valid key is given' );
		$this->assertIsString( $msg, 'should return string value' );
		$this->overrideConfigValue( MainConfigNames::LanguageCode, 'ko' );
		$msg = Util::msgText( 'test-prefix-block-block' );
		$this->assertSame( 'A가 B를 차단했습니다.', $msg, 'should return message in the content language' );
	}
}
