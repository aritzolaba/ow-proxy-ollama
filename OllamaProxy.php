<?php
/**
 * OllamaProxy – a transparent reverse‑proxy suitable for working with the Ollama API
 *
 * Usage:
 *
 *   1. Place this file (e.g. OllamaProxy.php) in a PHP enabled server.
 *   2. When calling Ollama API, prefix the URL of the proxy like so:
 *
 *      https://your‑domain.com/OllamaProxy.php?url=http://192.168.1.135:11434/api/chat
 *
 *   Basically, put the original Ollama endpoint URL you need after this placeholder:
 *
 *      https://your‑domain.com/OllamaProxy.php?url=
 *
 *   3. Example call in CLI curl:
 *
 *     curl -X POST -H "Content-Type: application/json" \
 *          -d '{"model":"llama3","messages":[{"role":"user","content":"Hi"}]}' \
 *          "https://your‑domain.com/OllamaProxy.php?url=http://192.168.1.135:11434/api/chat"
 */

class OllamaProxy {

	private $targetBaseUrl;
	private $connectTimeout = 10;
	private $requestTimeout = 1800; // 0 = no timeout

	public function __construct( string $targetBaseUrl = '' ) {
		$this->targetBaseUrl = $this->getCleanTargetURL( $targetBaseUrl );
	}

	public function handleRequest(): void {

		$method    = $_SERVER['REQUEST_METHOD'];
		$targetUrl = $this->buildTargetUrl();
		$headers   = $this->collectRequestHeaders();
		$body      = file_get_contents( 'php://input' );

		$ch = curl_init( $targetUrl );
		curl_setopt( $ch, CURLOPT_CUSTOMREQUEST, $method );
		curl_setopt( $ch, CURLOPT_HTTPHEADER, $headers );
		curl_setopt( $ch, CURLOPT_RETURNTRANSFER, false );
		curl_setopt( $ch, CURLOPT_HEADER, false );
		curl_setopt( $ch, CURLOPT_FOLLOWLOCATION, false );
		curl_setopt( $ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1 );
		curl_setopt( $ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeout );
		curl_setopt( $ch, CURLOPT_TIMEOUT, $this->requestTimeout );

		if ( $body !== false && strlen( $body ) > 0 ) {
			curl_setopt( $ch, CURLOPT_POSTFIELDS, $body );
		}

		curl_setopt( $ch, CURLOPT_HEADERFUNCTION, function (
			/** @noinspection PhpUnusedParameterInspection */
			$curl, $headerLine
		) {
			$headerLine = rtrim( $headerLine, "\r\n" );

			if ( preg_match( '#HTTP/\d\.\d\s+(\d{3})#', $headerLine, $matches ) ) {
				http_response_code( (int) $matches[1] );

				return strlen( $headerLine ) + 2; // +2 for the removed \r\n
			}

			if ( strpos( $headerLine, ':' ) !== false ) {
				[ $name, $value ] = explode( ':', $headerLine, 2 );
				$nameTrim = strtolower( trim( $name ) );
				if ( ! in_array( $nameTrim, [
					'connection',
					'keep-alive',
					'proxy-authenticate',
					'proxy-authorization',
					'te',
					'trailers',
					'upgrade',
					'transfer-encoding'
				], true ) ) {
					header( trim( $name ) . ': ' . trim( $value ), false );
				}
			}

			return strlen( $headerLine ) + 2;
		} );

		curl_setopt( $ch, CURLOPT_WRITEFUNCTION, function (
			/** @noinspection PhpUnusedParameterInspection */
			$curl, $data
		) {
			echo $data;
			flush();

			return strlen( $data );
		} );

		$ok = curl_exec( $ch );
		if ( $ok === false ) {
			http_response_code( 502 );
			echo 'Proxy error: ' . curl_error( $ch );
		}

		curl_close( $ch );
	}

	/* --------------------------------------------------------------------
	 * Helper methods
	 * -------------------------------------------------------------------- */

	private function buildTargetUrl(): string {
		$requestUri = $_SERVER['REQUEST_URI'];
		$scriptName = $_SERVER['SCRIPT_NAME'];

		// Remove the script name from the URI
		$path = substr( $requestUri, strlen( $scriptName ) );

		$query    = $_SERVER['QUERY_STRING'];
		$fullPath = $path . ( $query ? '?' . $query : '' );

		return $this->targetBaseUrl . $fullPath;
	}

	private function collectRequestHeaders(): array {
		$hopByHop = [
			'connection',
			'keep-alive',
			'proxy-authenticate',
			'proxy-authorization',
			'te',
			'trailers',
			'transfer-encoding',
			'upgrade'
		];

		$headers = [];

		if ( function_exists( 'getallheaders' ) ) {
			foreach ( getallheaders() as $name => $value ) {
				if ( in_array( strtolower( $name ), $hopByHop, true ) ) {
					continue;
				}
				$headers[] = $name . ': ' . $value;
			}
		} else {
			foreach ( $_SERVER as $key => $value ) {
				if ( strpos( $key, 'HTTP_' ) !== 0 ) {
					continue;
				}
				$name = str_replace( ' ', '-', ucwords( strtolower( str_replace( '_', ' ', substr( $key, 5 ) ) ) ) );
				if ( in_array( strtolower( $name ), $hopByHop, true ) ) {
					continue;
				}
				$headers[] = $name . ': ' . $value;
			}
		}

		return $headers;
	}

	private function getCleanTargetURL( $url = '' ) {

		$url = rtrim( substr( ! empty( $url ) ? $url : ( trim( ! empty( $_GET['url'] ) ? $_GET['url'] :
			( ! empty( $_POST['url'] ) ? $_POST['url'] : ( ! empty( $_REQUEST['url'] ) ? $_REQUEST['url'] : '' ) ) ) ),
			0, 250 ), '/' );

		$parsed = parse_url( $url );

		// Basic safety: only allow http:// or https:// URLs
		if ( empty( $parsed ) ||
		     ( ! empty( $parsed ) &&
		       ! in_array( strtolower( $parsed['scheme'] ?? '' ), [ 'http', 'https' ] ) ) ) {
			$url = '';
		}

		return $url;
	}
}
