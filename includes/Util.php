<?php

namespace MediaWiki\Extension\DiscordRCFeed;

use DerivativeContext;
use IContextSource;
use MediaWiki\Language\Language;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\Title\Title;
use MediaWiki\Utils\UrlUtils;
use Message;
use MessageSpecifier;
use Psr\Log\LoggerInterface;
use RecentChange;
use RequestContext;

final class Util {
	/** @var LoggerInterface */
	private static $logger = null;

	/**
	 * @return LoggerInterface
	 */
	public static function getLogger(): LoggerInterface {
		if ( !self::$logger ) {
			self::$logger = LoggerFactory::getInstance( 'DiscordRCFeed' );
		}
		return self::$logger;
	}

	/**
	 * @param string|string[]|MessageSpecifier $key Message key, or array of keys, or a MessageSpecifier
	 * @param mixed ...$params Normal message parameters
	 * @return string
	 */
	public static function msgText( $key, ...$params ): string {
		$message = new Message( $key );

		if ( $params ) {
			$message->params( ...$params );
		}
		return $message->inContentLanguage()->text();
	}

	/**
	 * Escapes colons so that Discord does not render something like ':100:' as an emoji.
	 * This works only on plain text. Inside link text Discord shows the backslashes.
	 * https://github.com/femiwiki/DiscordRCFeed/issues/103
	 * @param string $text
	 * @return string
	 */
	public static function escapeColons( string $text ): string {
		return str_replace( ':', '\:', $text );
	}

	/**
	 * @param UrlUtils $urlUtils
	 * @param string $server Value of $wgServer
	 * @param string $url
	 * @return bool
	 */
	public static function urlIsLocal( UrlUtils $urlUtils, string $server, string $url ): bool {
		$server = $urlUtils->parse( $server );
		$url = $urlUtils->parse( $url );
		$bitNames = [
			'scheme',
			'host',
			'port',
		];
		foreach ( $bitNames as $name ) {
			// @phan-suppress-next-line PhanTypeArraySuspiciousNullable
			if ( isset( $url[$name] ) && $server[$name] !== $url[$name] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * get a context which has the content language to prevent the message shown in an arbitrary language the editor
	 * uses.
	 * https://github.com/femiwiki/DiscordRCFeed/issues/6
	 * @param Language $contentLanguage
	 * @return IContextSource
	 */
	public static function getContentLanguageContext( Language $contentLanguage ): IContextSource {
		$context = new DerivativeContext( RequestContext::getMain() );
		$context->setLanguage( $contentLanguage );
		return $context;
	}

	/**
	 * @param RecentChange $rc
	 * @return Title|null
	 */
	public static function getTitleFromRC( RecentChange $rc ) {
		return Title::castFromPageReference( $rc->getPage() );
	}
}
