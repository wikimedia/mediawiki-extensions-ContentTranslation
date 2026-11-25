<?php

namespace ContentTranslation\Tests;

use ContentTranslation\SectionTranslationBeforePublishHandler;
use MediaWiki\Title\Title;
use MediaWiki\User\User;
use MediaWikiIntegrationTestCase;
use Wikimedia\Rdbms\IDBAccessObject;

/**
 * @covers \ContentTranslation\SectionTranslationBeforePublishHandler
 * @group ContentTranslation
 * @group Database
 */
class SectionTranslationBeforePublishHandlerTest extends MediaWikiIntegrationTestCase {

	private const IMPORTED = 'Imported text from the source wiki';

	protected function setUp(): void {
		parent::setUp();
		$this->overrideConfigValue( 'ContentTranslationContentImportForSectionTranslation', true );
	}

	private function runHandler( Title $title, User $user ): void {
		$services = $this->getServiceContainer();
		$handler = $this->getMockBuilder( SectionTranslationBeforePublishHandler::class )
			->setConstructorArgs( [
				$services->getContentHandlerFactory(),
				$services->getHttpRequestFactory(),
				$services->getWikiPageFactory(),
				$services->getMainConfig(),
			] )
			->onlyMethods( [ 'getPageContent' ] )
			->getMock();
		$handler->method( 'getPageContent' )->willReturn( self::IMPORTED );

		$handler->onSectionTranslationBeforePublish( $title, 'de', $user );
	}

	private function getText( Title $title ): ?string {
		$page = $this->getServiceContainer()->getWikiPageFactory()->newFromTitle( $title );
		$page->clear();
		$content = $page->getContent();
		return $content ? $content->serialize() : null;
	}

	public function testImportsPageThatUserCanEdit() {
		$title = Title::makeTitle( NS_MAIN, 'CX import target' );
		$this->editPage( $title, 'Old text' );

		$this->runHandler( $title, $this->getTestUser()->getUser() );

		$this->assertSame( self::IMPORTED, $this->getText( $title ) );
	}

	public function testDoesNotImportOverProtectedPage() {
		$title = Title::makeTitle( NS_MAIN, 'CX protected target' );
		$this->editPage( $title, 'Old text' );
		$sysop = $this->getTestSysop()->getUser();
		$cascade = false;
		$this->getServiceContainer()->getWikiPageFactory()->newFromTitle( $title )
			->doUpdateRestrictions( [ 'edit' => 'sysop' ], [], $cascade, 'test', $sysop );

		$this->runHandler( $title, $this->getTestUser()->getUser() );

		$this->assertSame( 'Old text', $this->getText( $title ) );
	}

	public function testDoesNotImportOverInterfaceMessage() {
		$title = Title::makeTitle( NS_MEDIAWIKI, 'Sitenotice' );
		$this->editPage( $title, 'Old notice' );

		$this->runHandler( $title, $this->getTestUser()->getUser() );

		$this->assertSame( 'Old notice', $this->getText( $title ) );
	}

	public function testDoesNotImportOverSiteScript() {
		$title = Title::makeTitle( NS_MEDIAWIKI, 'Common.js' );
		$this->editPage( $title, '// old script' );

		$this->runHandler( $title, $this->getTestUser()->getUser() );

		$this->assertSame( '// old script', $this->getText( $title ) );
	}

	public function testDoesNotImportOverOwnUserScript() {
		// The user may edit this page, but it is not wikitext
		$user = $this->getTestUser()->getUser();
		$title = Title::makeTitle( NS_USER, $user->getName() . '/common.js' );
		$this->editPage( $title, '// old script', '', NS_MAIN, $user );

		$this->runHandler( $title, $user );

		$this->assertSame( '// old script', $this->getText( $title ) );
	}

	public function testDoesNotCreateCreateProtectedPage() {
		$title = Title::makeTitle( NS_MAIN, 'CX create-protected target' );
		$sysop = $this->getTestSysop()->getUser();
		$cascade = false;
		$this->getServiceContainer()->getWikiPageFactory()->newFromTitle( $title )
			->doUpdateRestrictions( [ 'create' => 'sysop' ], [], $cascade, 'test', $sysop );

		$this->runHandler( $title, $this->getTestUser()->getUser() );

		$this->assertFalse( $title->exists( IDBAccessObject::READ_LATEST ) );
	}

	public function testDoesNotCreateSiteScript() {
		$title = Title::makeTitle( NS_MEDIAWIKI, 'Gadget-cx-test.js' );

		$this->runHandler( $title, $this->getTestUser()->getUser() );

		$this->assertFalse( $title->exists( IDBAccessObject::READ_LATEST ) );
	}
}
