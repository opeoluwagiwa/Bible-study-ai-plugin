<?php
/**
 * An AI provider with scripted answers, for tests. Mount it as a must-use plugin.
 *
 * It goes through the real WordPress AI Client, so model selection, tool calls and
 * structured output are all exercised. Only the model itself is fake. Words in the
 * question choose the script: "misquote", "outage" and "loop" trigger the unhappy paths.
 *
 * @package BibleStudyAI
 */

namespace BibleStudyAI\Tests;

use RuntimeException;
use WordPress\AiClient\AiClient;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Messages\DTO\ModelMessage;
use WordPress\AiClient\Messages\Enums\MessagePartChannelEnum;
use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\AbstractProvider;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelConfig;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\Models\TextGeneration\Contracts\TextGenerationModelInterface;
use WordPress\AiClient\Results\DTO\Candidate;
use WordPress\AiClient\Results\DTO\GenerativeAiResult;
use WordPress\AiClient\Results\DTO\TokenUsage;
use WordPress\AiClient\Results\Enums\FinishReasonEnum;
use WordPress\AiClient\Tools\DTO\FunctionCall;

defined( 'ABSPATH' ) || exit;

final class FakeModel implements ModelInterface, TextGenerationModelInterface {

	/** @var list<array{prompt: array, config: ModelConfig}> Every request the plugin made. */
	public static array $requests = array();

	private ModelConfig $config;

	public function __construct( private ModelMetadata $metadata, private ProviderMetadata $provider ) {
		$this->config = ModelConfig::fromArray( array() );
	}

	public function metadata(): ModelMetadata {
		return $this->metadata;
	}

	public function providerMetadata(): ProviderMetadata {
		return $this->provider;
	}

	public function setConfig( ModelConfig $config ): void {
		$this->config = $config;
	}

	public function getConfig(): ModelConfig {
		return $this->config;
	}

	public function generateTextResult( array $prompt ): GenerativeAiResult {
		self::$requests[] = array(
			'prompt' => $prompt,
			'config' => $this->config,
		);

		$question = '';
		$result   = null;
		foreach ( $prompt as $message ) {
			foreach ( $message->getParts() as $part ) {
				if ( $message->getRole()->isUser() && $part->getType()->isText() ) {
					$question = $part->getText();
					$result   = null;
				} elseif ( $part->getType()->isFunctionResponse() ) {
					$result = $part->getFunctionResponse()->getResponse();
				}
			}
		}

		if ( str_contains( $question, 'outage' ) ) {
			throw new RuntimeException( 'Provider said: account acct_123 is out of credit.' );
		}

		$parts = array( new MessagePart( 'Private reasoning.', MessagePartChannelEnum::thought() ) );
		if ( $this->config->getOutputSchema() ) {
			$parts[] = new MessagePart( $this->plan( $question, count( $prompt ) > 1 ) );
		} elseif ( null === $result || str_contains( $question, 'loop' ) ) {
			$parts[] = new MessagePart( new FunctionCall( 'call_1', 'wpab__bible-study-ai__get-passage', array( 'reference' => 'Philippians 4:6-7' ) ) );
		} else {
			$parts[] = new MessagePart( $this->answer( $question, $result ) );
		}

		return new GenerativeAiResult(
			'fake',
			array( new Candidate( new ModelMessage( $parts ), FinishReasonEnum::stop() ) ),
			new TokenUsage( 1, 1, 2 ),
			$this->provider,
			$this->metadata
		);
	}

	private function answer( string $question, array $passage ): string {
		if ( str_contains( $question, 'misquote' ) ) {
			return "Paul writes, \"Do not worry about a single thing, ever\" (Philippians 4:6).\n\nJames agrees in James 1:99, and John 3:16 gives the reason.\n\n<img src=x onerror=alert(1)> [bad](javascript:alert(1))";
		}
		return "Paul tells the Philippians to swap worry for prayer. He writes, \"{$passage['verses'][0]['text']}\" (Philippians 4:6).\n\nTwo things stand out:\n\n- **Thanksgiving** comes with the asking, so prayer starts from what God has already done.\n- The promise is *peace*, and not a particular outcome.\n\nHe had learned this in hard places (Philippians 4:11-13), and Peter gives the same advice in 1 Peter 5:7.\n\nWhat would you name first if you prayed this way tonight?";
	}

	private function plan( string $prompt, bool $corrected ): string {
		$passages = array( 'Philippians 4:4-9', 'Matthew 6:25-34', '1 Pet 5:6-11', 'Psalm 23', 'Isaiah 41:8-13', 'John 14:25-31', 'Romans 8:31-39' );
		if ( ! $corrected ) {
			$passages[1] = 'Matthew 6:25-99';
		}
		return (string) wp_json_encode(
			array(
				'title'        => 'Peace when you are anxious',
				'introduction' => 'These passages move from the command not to worry to the reasons behind it. Start with Paul, then hear Jesus say it first.',
				'days'         => array_map(
					static fn( string $passage ): array => array(
						'passage'  => $passage,
						'focus'    => 'Notice what the writer says about God before he says anything about you.',
						'question' => 'Where does this meet something you are carrying this week?',
					),
					$passages
				),
			)
		);
	}
}

final class FakeProvider extends AbstractProvider {

	protected static function createModel( ModelMetadata $model, ProviderMetadata $provider ): ModelInterface {
		return new FakeModel( $model, $provider );
	}

	protected static function createProviderMetadata(): ProviderMetadata {
		return new ProviderMetadata( 'fake', 'Fake', ProviderTypeEnum::server() );
	}

	protected static function createProviderAvailability(): ProviderAvailabilityInterface {
		return new class() implements ProviderAvailabilityInterface {
			public function isConfigured(): bool {
				return ! get_option( 'fake_provider_off' );
			}
		};
	}

	protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface {
		return new class() implements ModelMetadataDirectoryInterface {
			public function listModelMetadata(): array {
				return array( $this->getModelMetadata( 'fake-1' ) );
			}
			public function hasModelMetadata( string $id ): bool {
				return 'fake-1' === $id;
			}
			public function getModelMetadata( string $id ): ModelMetadata {
				$text = array( array( ModalityEnum::text() ) );
				return new ModelMetadata(
					$id,
					'Fake 1',
					array( CapabilityEnum::textGeneration(), CapabilityEnum::chatHistory() ),
					array(
						new SupportedOption( OptionEnum::inputModalities(), $text ),
						new SupportedOption( OptionEnum::outputModalities(), $text ),
						new SupportedOption( OptionEnum::systemInstruction() ),
						new SupportedOption( OptionEnum::maxTokens() ),
						new SupportedOption( OptionEnum::functionDeclarations() ),
						new SupportedOption( OptionEnum::outputMimeType() ),
						new SupportedOption( OptionEnum::outputSchema() ),
					)
				);
			}
		};
	}
}

add_action( 'init', static fn() => AiClient::defaultRegistry()->registerProvider( FakeProvider::class ), 5 );
