<?php
defined( 'ABSPATH' ) || exit;

/**
 * Actualizador ligero desde GitHub.
 *
 * El repositorio se declara en el header del plugin:
 *   SearchHub Repo: owner/repo
 *
 * Cada release debe publicarse en GitHub con una etiqueta (ej. v1.1.0) y un
 * asset llamado "searchhub-v1.1.0.zip" (o "searchhub.zip") cuya carpeta
 * interna sea "searchhub" (así WordPress la instala sobre el mismo slug y no
 * rompe la activación). También se aceptan assets con el nombre anterior ge-buscador*.zip.
 */
class GE_Buscador_Updater {

	const HEADER_REPO = 'SearchHub Repo';
	const CACHE_KEY   = 'ge_buscador_updater_latest';
	const CACHE_TTL   = 12 * HOUR_IN_SECONDS;
	const ASSET_NAME  = 'searchhub.zip';
	const SLUG        = 'searchhub';

	private static $instance = null;
	private $repo = '';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->repo = $this->get_repo();

		if ( ! $this->repo ) {
			return;
		}
		if ( defined( 'GE_BUSCADOR_DISABLE_UPDATER' ) && GE_BUSCADOR_DISABLE_UPDATER ) {
			return;
		}

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_information' ), 10, 3 );
	}

	private function get_repo() {
		$data = get_file_data( GE_BUSCADOR_FILE, array( 'repo' => self::HEADER_REPO ), false );
		$repo = isset( $data['repo'] ) ? trim( $data['repo'] ) : '';
		return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : '';
	}

	/**
	 * Elige el ZIP de la release: primero el que lleva la versión en el nombre,
	 * luego el genérico "ge-buscador.zip" y, por último, cualquier
	 * "ge-buscador*.zip".
	 */
	private function elegir_paquete( $assets, $version ) {
		$assets     = (array) $assets;
		$candidatos = array(
			'searchhub-v' . $version . '.zip',
			'searchhub-' . $version . '.zip',
			self::ASSET_NAME,
			'ge-buscador-v' . $version . '.zip',
			'ge-buscador-' . $version . '.zip',
			'ge-buscador.zip',
		);

		foreach ( $candidatos as $nombre ) {
			foreach ( $assets as $asset ) {
				if ( isset( $asset['name'], $asset['browser_download_url'] ) && $nombre === $asset['name'] ) {
					return $asset['browser_download_url'];
				}
			}
		}

		foreach ( $assets as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && preg_match( '/^(searchhub|ge-buscador).*\.zip$/i', $asset['name'] ) ) {
				return $asset['browser_download_url'];
			}
		}

		return '';
	}

	/**
	 * Devuelve la última release publicada (cacheada por 12 horas).
	 *
	 * @return array|null { version, package, url, notes, name }
	 */
	private function get_latest() {
		$cached = get_transient( self::CACHE_KEY );
		if ( false !== $cached ) {
			return $cached ? $cached : null;
		}

		$releases = wp_remote_get(
			sprintf( 'https://api.github.com/repos/%s/releases?per_page=5', $this->repo ),
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'SearchHub-Updater',
				),
			)
		);

		$latest = null;

		if ( ! is_wp_error( $releases ) && 200 === wp_remote_retrieve_response_code( $releases ) ) {
			$body = json_decode( wp_remote_retrieve_body( $releases ), true );

			if ( is_array( $body ) ) {
				foreach ( $body as $release ) {
					if ( ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) || empty( $release['tag_name'] ) ) {
						continue;
					}
					$version = ltrim( $release['tag_name'], 'v' );
					if ( ! version_compare( $version, '0', '>' ) ) {
						continue;
					}
					$package = $this->elegir_paquete( isset( $release['assets'] ) ? $release['assets'] : array(), $version );
					if ( ! $package ) {
						continue;
					}
					$latest = array(
						'version' => $version,
						'package' => $package,
						'url'     => ! empty( $release['html_url'] ) ? $release['html_url'] : sprintf( 'https://github.com/%s/releases', $this->repo ),
						'notes'   => ! empty( $release['body'] ) ? $release['body'] : '',
						'name'    => ! empty( $release['name'] ) ? $release['name'] : $release['tag_name'],
					);
					break;
				}
			}
		}

		// Guardamos también los fallos para no martillear la API de GitHub.
		set_transient( self::CACHE_KEY, $latest ? $latest : null, self::CACHE_TTL );

		return $latest;
	}

	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}
		$file = plugin_basename( GE_BUSCADOR_FILE );
		if ( ! isset( $transient->checked[ $file ] ) ) {
			return $transient;
		}

		$latest = $this->get_latest();
		if ( ! $latest ) {
			return $transient;
		}
		if ( version_compare( $latest['version'], $transient->checked[ $file ], '>' ) ) {
			$transient->response[ $file ] = (object) array(
				'slug'        => self::SLUG,
				'plugin'      => $file,
				'new_version' => $latest['version'],
				'url'         => $latest['url'],
				'package'     => $latest['package'],
			);
		}

		return $transient;
	}

	public function plugin_information( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $res;
		}
		$latest = $this->get_latest();
		if ( ! $latest ) {
			return $res;
		}
		return (object) array(
			'slug'        => self::SLUG,
			'name'        => 'SearchHub',
			'version'     => $latest['version'],
			'author'      => 'mayquiperu',
			'homepage'    => sprintf( 'https://github.com/%s', $this->repo ),
			'release_url' => $latest['url'],
			'sections'    => array(
				'description' => __( 'Buscador para Elementor y shortcodes: colegios de la feria virtual, productos de WooCommerce y páginas.', 'searchhub' ),
				'changelog'   => nl2br( esc_html( $latest['notes'] ) ),
			),
		);
	}
}
