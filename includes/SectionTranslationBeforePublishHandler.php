<?php
namespace ContentTranslation;

use MediaWiki\CommentStore\CommentStoreComment;
use MediaWiki\Config\Config;
use MediaWiki\Content\ContentHandlerFactory;
use MediaWiki\Http\HttpRequestFactory;
use MediaWiki\Json\FormatJson;
use MediaWiki\Page\WikiPageFactory;
use MediaWiki\Revision\SlotRecord;
use MediaWiki\Title\Title;
use MediaWiki\User\User;

class SectionTranslationBeforePublishHandler implements SectionTranslationBeforePublishHook {

	/** @var ContentHandlerFactory */
	private $contentHandlerFactory;

	/** @var HttpRequestFactory */
	private $httpRequestFactory;

	/** @var WikiPageFactory */
	private $wikiPageFactory;

	/** @var Config */
	private $config;

	/**
	 * @param ContentHandlerFactory $contentHandlerFactory
	 * @param HttpRequestFactory $httpRequestFactory
	 * @param WikiPageFactory $wikiPageFactory
	 * @param Config $config
	 */
	public function __construct(
		ContentHandlerFactory $contentHandlerFactory,
		HttpRequestFactory $httpRequestFactory,
		WikiPageFactory $wikiPageFactory,
		Config $config
	) {
		$this->contentHandlerFactory = $contentHandlerFactory;
		$this->httpRequestFactory = $httpRequestFactory;
		$this->wikiPageFactory = $wikiPageFactory;
		$this->config = $config;
	}

	/** @inheritDoc */
	public function onSectionTranslationBeforePublish( Title $title, string $language, User $user ): void {
		if ( !$this->config->get( 'ContentTranslationContentImportForSectionTranslation' ) ) {
			return;
		}

		// The import runs before the API module checks whether the user may edit the
		// target page, so check it here, as a save does. For a missing page this also
		// checks creation. Only import over wikitext pages: the content is saved as
		// wikitext, and other models (such as site JS) have their own rights.
		if ( $title->getContentModel() !== CONTENT_MODEL_WIKITEXT ) {
			return;
		}
		if ( !$user->authorizeWrite( 'edit', $title ) ) {
			return;
		}

		$pageContent = $this->getPageContent( $title->getPrefixedDBkey(), $language );
		if ( $pageContent === null ) {
			return;
		}
		$contentHandler = $this->contentHandlerFactory->getContentHandler( CONTENT_MODEL_WIKITEXT );
		$content = $contentHandler->unserializeContent( $pageContent );
		$editMessage = 'Auto-created by SectionTranslation:onSectionTranslationBeforePublish';

		$page = $this->wikiPageFactory->newFromTitle( $title->toPageIdentity() );
		$updater = $page->newPageUpdater( $user );
		$updater->setContent( SlotRecord::MAIN, $content );
		$updater->saveRevision( CommentStoreComment::newUnsavedComment( $editMessage ) );
	}

	protected function doAPIRequest( string $url ): ?string {
		$response = $this->httpRequestFactory->create( $url, [], __METHOD__ );
		$status = $response->execute();
		if ( !$status->isOK() ) {
			return null;
		}
		return $response->getContent();
	}

	public function getPageContent( string $title, string $language ): ?string {
		$baseUrl = SiteMapper::getApiURL( $language );
		$query = [
			'action' => 'query',
			'format' => 'json',
			'formatversion' => 2,
			'prop' => 'revisions',
			'rvprop' => 'content',
			'titles' => $title
		];
		$url = wfAppendQuery( $baseUrl, $query );
		$resp = $this->doAPIRequest( $url );

		if ( $resp === null ) {
			return null;
		}

		$json = FormatJson::decode( $resp, true );
		$page = null;
		if ( isset( $json['query']['pages'] ) ) {
			$pages = array_values( $json['query']['pages'] );
			if ( count( $pages ) === 1 ) {
				$page = $pages[0];
			}
		}

		if ( isset( $page['missing'] ) ) {
			// Page does not exist. Nothing to do.
			return null;
		}

		return $page['revisions'][0]['content'] ?? null;
	}
}
