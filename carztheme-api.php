<?php
/**
 * Plugin Name: Paradigma REST API 
 * Plugin URI: https://paradigma.lat
 * Description: Cria endpoints REST API personalizados para listar todos os veículos com suas informações completas. Quando solicitado via GET, retorna JSON com todos os dados dos carros.
 * Version: 2.0.0
 * Author: UnkDev
 * Author URI: https://unkdev.com.br
 * Text Domain: carztheme-api
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.0
 */

// Se este arquivo for chamado diretamente, aborte.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Definir constantes do plugin
define( 'CARZ_API_VERSION', '2.0.0' );
define( 'CARZ_API_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CARZ_API_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Classe principal do plugin
 */
class Carz_REST_API_Provider {

	/**
	 * Instância única do plugin
	 */
	private static $instance = null;

	/**
	 * Slug do post type de carros
	 */
	private $cars_post_type = 'cpt_cars';

	/**
	 * Namespace da API REST padrão do WordPress
	 */
	private $api_namespace = 'carz-api/v1';

	/**
	 * Retorna a instância única do plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Construtor privado para Singleton
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Inicializa os hooks do WordPress
	 */
	private function init_hooks() {
		// Verificar se TRX Addons está ativo
		add_action( 'plugins_loaded', array( $this, 'check_dependencies' ) );
		
		// Registrar endpoints REST API padrão do WordPress
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		
		// Adicionar página de configurações no admin
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		
		// Adicionar coluna no admin
		add_filter( 'manage_' . $this->cars_post_type . '_posts_columns', array( $this, 'add_sync_column' ) );
		add_action( 'manage_' . $this->cars_post_type . '_posts_custom_column', array( $this, 'show_sync_column_content' ), 10, 2 );
		
		// Adicionar avisos de admin
		add_action( 'admin_notices', array( $this, 'show_admin_notices' ) );
		
		// Adicionar rewrite rules para endpoint personalizado
		add_action( 'init', array( $this, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_custom_endpoint' ) );
		
		// Hook de ativação para flush rewrite rules
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );
		
		// Adicionar scripts admin
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		
		// AJAX para gerar API Key
		add_action( 'wp_ajax_carz_generate_api_key', array( $this, 'ajax_generate_api_key' ) );
		
		// AJAX para testar endpoint
		add_action( 'wp_ajax_carz_test_endpoint', array( $this, 'ajax_test_endpoint' ) );
	}

	/**
	 * Hook de ativação do plugin
	 */
	public function activate() {
		$this->add_rewrite_rules();
		flush_rewrite_rules();
	}

	/**
	 * Hook de desativação do plugin
	 */
	public function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Verifica se as dependências estão ativas
	 */
	public function check_dependencies() {
		if ( ! defined( 'TRX_ADDONS_VERSION' ) ) {
			add_action( 'admin_notices', array( $this, 'trx_addons_missing_notice' ) );
			return false;
		}

		// Verificar se o CPT de carros existe
		if ( ! post_type_exists( $this->cars_post_type ) ) {
			add_action( 'admin_notices', array( $this, 'cars_cpt_missing_notice' ) );
			return false;
		}

		return true;
	}

	/**
	 * Aviso quando TRX Addons não está ativo
	 */
	public function trx_addons_missing_notice() {
		?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'Carz REST API Provider requer o TRX Addons para funcionar. Por favor, instale e ative o TRX Addons.', 'carztheme-api' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Aviso quando CPT de carros não existe
	 */
	public function cars_cpt_missing_notice() {
		?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'Carz REST API Provider: O Custom Post Type de Carros não foi encontrado. Verifique se o TRX Addons está configurado corretamente.', 'carztheme-api' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Registra as rotas REST API padrão do WordPress
	 */
	public function register_rest_routes() {
		// Rota para listar todos os carros
		register_rest_route( $this->api_namespace, '/vehicles', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_all_vehicles' ),
			'permission_callback' => array( $this, 'check_api_permission' ),
		) );

		// Rota para obter um carro específico
		register_rest_route( $this->api_namespace, '/vehicles/(?P<id>\d+)', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_single_vehicle' ),
			'permission_callback' => array( $this, 'check_api_permission' ),
			'args'                => array(
				'id' => array(
					'validate_callback' => function( $param ) {
						return is_numeric( $param );
					},
				),
			),
		) );
	}

	/**
	 * Verifica permissão de acesso à API
	 */
	public function check_api_permission( $request ) {
		$require_auth = get_option( 'carz_api_require_auth', '0' );
		
		// Se não requer autenticação, permitir acesso
		if ( $require_auth !== '1' ) {
			return true;
		}

		// Verificar API Key no header ou query string
		$api_key = $request->get_header( 'X-API-Key' );
		if ( empty( $api_key ) ) {
			$api_key = $request->get_param( 'api_key' );
		}

		$stored_key = get_option( 'carz_api_key', '' );
		
		if ( empty( $stored_key ) || $api_key !== $stored_key ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'API Key inválida ou ausente.', 'carztheme-api' ),
				array( 'status' => 401 )
			);
		}

		return true;
	}

	/**
	 * Retorna todos os veículos via REST API padrão
	 */
	public function get_all_vehicles( $request ) {
		$args = array(
			'post_type'      => $this->cars_post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$cars = get_posts( $args );
		$vehicles_data = array();

		foreach ( $cars as $car ) {
			$vehicles_data[] = $this->get_car_data( $car->ID );
		}

		// Retornar array direto (cada item será processado separadamente)
		return new WP_REST_Response( $vehicles_data, 200 );
	}

	/**
	 * Retorna um veículo específico via REST API padrão
	 */
	public function get_single_vehicle( $request ) {
		$car_id = $request->get_param( 'id' );
		
		if ( get_post_type( $car_id ) !== $this->cars_post_type ) {
			return new WP_Error(
				'rest_not_found',
				__( 'Veículo não encontrado.', 'carztheme-api' ),
				array( 'status' => 404 )
			);
		}

		$car_data = $this->get_car_data( $car_id );

		// Retornar objeto direto (sem wrapper)
		return new WP_REST_Response( $car_data, 200 );
	}

	/**
	 * Adiciona rewrite rules para endpoint personalizado
	 */
	public function add_rewrite_rules() {
		$custom_endpoint = get_option( 'carz_api_custom_endpoint', '' );
		
		if ( ! empty( $custom_endpoint ) ) {
			$endpoint = trim( $custom_endpoint, '/' );
			add_rewrite_rule( '^' . $endpoint . '/?$', 'index.php?carz_api_endpoint=vehicles', 'top' );
			add_rewrite_rule( '^' . $endpoint . '/([0-9]+)/?$', 'index.php?carz_api_endpoint=vehicle&carz_vehicle_id=$matches[1]', 'top' );
		}
	}

	/**
	 * Adiciona query vars personalizadas
	 */
	public function add_query_vars( $vars ) {
		$vars[] = 'carz_api_endpoint';
		$vars[] = 'carz_vehicle_id';
		return $vars;
	}

	/**
	 * Processa requisições para o endpoint personalizado
	 */
	public function handle_custom_endpoint() {
		$endpoint = get_query_var( 'carz_api_endpoint' );
		
		if ( empty( $endpoint ) ) {
			return;
		}

		// Verificar autenticação
		$require_auth = get_option( 'carz_api_require_auth', '0' );
		
		if ( $require_auth === '1' ) {
			$api_key = isset( $_GET['api_key'] ) ? sanitize_text_field( $_GET['api_key'] ) : '';
			if ( empty( $api_key ) ) {
				$api_key = isset( $_SERVER['HTTP_X_API_KEY'] ) ? sanitize_text_field( $_SERVER['HTTP_X_API_KEY'] ) : '';
			}

			$stored_key = get_option( 'carz_api_key', '' );
			
			if ( empty( $stored_key ) || $api_key !== $stored_key ) {
				status_header( 401 );
				header( 'Content-Type: application/json; charset=utf-8' );
				echo wp_json_encode( array(
					'success' => false,
					'message' => __( 'API Key inválida ou ausente.', 'carztheme-api' ),
				) );
				exit;
			}
		}

		// Processar endpoint
		if ( $endpoint === 'vehicles' ) {
			$this->output_all_vehicles();
		} elseif ( $endpoint === 'vehicle' ) {
			$vehicle_id = get_query_var( 'carz_vehicle_id' );
			$this->output_single_vehicle( $vehicle_id );
		}

		exit;
	}

	/**
	 * Retorna JSON de todos os veículos para endpoint personalizado
	 */
	private function output_all_vehicles() {
		$args = array(
			'post_type'      => $this->cars_post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$cars = get_posts( $args );

		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Methods: GET' );
		header( 'Access-Control-Allow-Headers: X-API-Key, Content-Type' );
		
		// Configurar flags JSON
		$json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
		if ( isset( $_GET['pretty'] ) ) {
			$json_flags |= JSON_PRETTY_PRINT;
		}
		
		// Retornar array de veículos (n8n processa automaticamente como itens separados)
		$vehicles_data = array();
		foreach ( $cars as $car ) {
			$vehicles_data[] = $this->get_car_data( $car->ID );
		}
		
		echo wp_json_encode( $vehicles_data, $json_flags );
	}

	/**
	 * Retorna JSON de um veículo específico para endpoint personalizado
	 */
	private function output_single_vehicle( $car_id ) {
		if ( get_post_type( $car_id ) !== $this->cars_post_type ) {
			status_header( 404 );
			header( 'Content-Type: application/json; charset=utf-8' );
			echo wp_json_encode( array(
				'error' => __( 'Veículo não encontrado.', 'carztheme-api' ),
			) );
			return;
		}

		$car_data = $this->get_car_data( $car_id );

		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'Access-Control-Allow-Methods: GET' );
		header( 'Access-Control-Allow-Headers: X-API-Key, Content-Type' );
		
		// Configurar flags JSON
		$json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
		if ( isset( $_GET['pretty'] ) ) {
			$json_flags |= JSON_PRETTY_PRINT;
		}
		
		echo wp_json_encode( $car_data, $json_flags );
	}

	/**
	 * Extrai todos os dados de um carro
	 */
	private function get_car_data( $car_id ) {
		$car = get_post( $car_id );

		if ( ! $car ) {
			return array();
		}

		// Obter o array de opções do TRX Addons
		$trx_options = get_post_meta( $car_id, 'trx_addons_options', true );
		if ( ! is_array( $trx_options ) ) {
			$trx_options = array();
		}

		// Dados básicos
		$data = array(
			'id'          => $car->ID,
			'title'       => $car->post_title,
			'description' => $car->post_content,
			'excerpt'     => $car->post_excerpt,
			'slug'        => $car->post_name,
			'status'      => $car->post_status,
			'date'        => $car->post_date,
			'modified'    => $car->post_modified,
			'url'         => get_permalink( $car->ID ),
		);

		// Imagem destacada
		$thumbnail_id = get_post_thumbnail_id( $car->ID );
		if ( $thumbnail_id ) {
			$data['featured_image'] = array(
				'id'    => $thumbnail_id,
				'url'   => wp_get_attachment_url( $thumbnail_id ),
				'sizes' => array(
					'thumbnail' => wp_get_attachment_image_url( $thumbnail_id, 'thumbnail' ),
					'medium'    => wp_get_attachment_image_url( $thumbnail_id, 'medium' ),
					'large'     => wp_get_attachment_image_url( $thumbnail_id, 'large' ),
					'full'      => wp_get_attachment_image_url( $thumbnail_id, 'full' ),
				),
			);
		} else {
			$data['featured_image'] = null;
		}

		// Galeria de imagens - Processar string separada por pipes
		$gallery_string = isset( $trx_options['gallery'] ) ? $trx_options['gallery'] : '';
		$data['gallery'] = array();
		
		if ( ! empty( $gallery_string ) ) {
			$gallery_urls = explode( '|', $gallery_string );
			foreach ( $gallery_urls as $img_url ) {
				$img_url = trim( $img_url );
				if ( ! empty( $img_url ) ) {
					$img_id = attachment_url_to_postid( $img_url );
					$data['gallery'][] = array(
						'id'    => $img_id,
						'url'   => $img_url,
						'sizes' => array(
							'thumbnail' => $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : $img_url,
							'medium'    => $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : $img_url,
							'large'     => $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : $img_url,
							'full'      => $img_url,
						),
					);
				}
			}
		}

		// Preços - Buscar no array trx_addons_options e em meta keys individuais
		$price = isset( $trx_options['price'] ) ? $trx_options['price'] : get_post_meta( $car->ID, 'trx_addons_cars_price', true );
		$price2 = isset( $trx_options['price2'] ) ? $trx_options['price2'] : '';
		
		$data['prices'] = array(
			'price'         => $price,
			'price2'        => $price2,
			'price_prefix'  => isset( $trx_options['before_price'] ) ? $trx_options['before_price'] : '',
			'price2_prefix' => isset( $trx_options['after_price'] ) ? $trx_options['after_price'] : '',
		);

		// Taxonomias
		$data['taxonomies'] = array();
		
		// Fabricante (Maker)
		$makers = wp_get_post_terms( $car->ID, 'cpt_cars_maker' );
		if ( ! is_wp_error( $makers ) && ! empty( $makers ) ) {
			$data['taxonomies']['maker'] = array();
			foreach ( $makers as $maker ) {
				$data['taxonomies']['maker'][] = array(
					'id'   => $maker->term_id,
					'name' => $maker->name,
					'slug' => $maker->slug,
				);
			}
		}

		// Tipo (Type)
		$types = wp_get_post_terms( $car->ID, 'cpt_cars_type' );
		if ( ! is_wp_error( $types ) && ! empty( $types ) ) {
			$data['taxonomies']['type'] = array();
			foreach ( $types as $type ) {
				$data['taxonomies']['type'][] = array(
					'id'   => $type->term_id,
					'name' => $type->name,
					'slug' => $type->slug,
				);
			}
		}

		// Status
		$statuses = wp_get_post_terms( $car->ID, 'cpt_cars_status' );
		if ( ! is_wp_error( $statuses ) && ! empty( $statuses ) ) {
			$data['taxonomies']['status'] = array();
			foreach ( $statuses as $status ) {
				$data['taxonomies']['status'][] = array(
					'id'   => $status->term_id,
					'name' => $status->name,
					'slug' => $status->slug,
				);
			}
		}

		// Especificações técnicas - Buscar no array trx_addons_options
		$model_term = isset( $trx_options['model'] ) ? get_term( $trx_options['model'], 'cpt_cars_model' ) : null;
		$model_name = ( $model_term && ! is_wp_error( $model_term ) ) ? $model_term->name : '';
		
		// Potência (engine power)
		$power = '';
		if ( isset( $trx_options['engine_power_horses'] ) ) {
			$power = $trx_options['engine_power_horses'] . ' cv';
		}
		
		// Engine size com prefixo
		$engine_size = isset( $trx_options['engine_size'] ) ? $trx_options['engine_size'] : '';
		if ( ! empty( $engine_size ) && isset( $trx_options['engine_size_prefix'] ) ) {
			$engine_size .= ' ' . $trx_options['engine_size_prefix'];
		}
		
		// Mileage com prefixo
		$mileage = isset( $trx_options['mileage'] ) ? $trx_options['mileage'] : get_post_meta( $car->ID, 'trx_addons_cars_mileage', true );
		$mileage_prefix = isset( $trx_options['mileage_prefix'] ) ? $trx_options['mileage_prefix'] : '';
		if ( ! empty( $mileage ) && ! empty( $mileage_prefix ) ) {
			$mileage .= ' ' . $mileage_prefix;
		}
		
		$data['specifications'] = array(
			'model'             => $model_name,
			'id'                => isset( $trx_options['id'] ) ? $trx_options['id'] : get_post_meta( $car->ID, 'trx_addons_cars_id', true ),
			'year'              => isset( $trx_options['produced'] ) ? $trx_options['produced'] : get_post_meta( $car->ID, 'trx_addons_cars_produced', true ),
			'mileage'           => $mileage,
			'fuel'              => isset( $trx_options['fuel'] ) ? $trx_options['fuel'] : get_post_meta( $car->ID, 'trx_addons_cars_fuel', true ),
			'engine_size'       => $engine_size,
			'engine_type'       => isset( $trx_options['engine_type'] ) ? $trx_options['engine_type'] : '',
			'power'             => $power,
			'power_wt'          => isset( $trx_options['engine_power_wt'] ) ? $trx_options['engine_power_wt'] . ' kW' : '',
			'transmission'      => isset( $trx_options['transmission'] ) ? $trx_options['transmission'] : get_post_meta( $car->ID, 'trx_addons_cars_transmission', true ),
			'drive'             => isset( $trx_options['type_drive'] ) ? $trx_options['type_drive'] : get_post_meta( $car->ID, 'trx_addons_cars_type_drive', true ),
			'color'             => isset( $trx_options['color'] ) ? $trx_options['color'] : get_post_meta( $car->ID, 'trx_addons_cars_color', true ),
			'doors'             => isset( $trx_options['doors'] ) ? $trx_options['doors'] : get_post_meta( $car->ID, 'trx_addons_cars_doors', true ),
			'seats'             => isset( $trx_options['seats'] ) ? $trx_options['seats'] : get_post_meta( $car->ID, 'trx_addons_cars_seats', true ),
			'exterior_color'    => isset( $trx_options['exterior_color'] ) ? $trx_options['exterior_color'] : '',
			'interior_color'    => isset( $trx_options['interior_color'] ) ? $trx_options['interior_color'] : '',
			'condition'         => isset( $trx_options['condition'] ) ? $trx_options['condition'] : '',
			'vin'               => isset( $trx_options['vin'] ) ? $trx_options['vin'] : '',
			'registration_date' => isset( $trx_options['registration_date'] ) ? $trx_options['registration_date'] : '',
		);

		// Localização
		$data['location'] = array(
			'city'     => isset( $trx_options['city'] ) ? $trx_options['city'] : '',
			'country'  => isset( $trx_options['country'] ) ? $trx_options['country'] : '',
			'address'  => isset( $trx_options['address'] ) ? $trx_options['address'] : '',
			'location' => isset( $trx_options['location'] ) ? $trx_options['location'] : '',
		);

		// Características/Features - Buscar da taxonomia cpt_cars_features
		$features_terms = wp_get_post_terms( $car->ID, 'cpt_cars_features' );
		$data['features'] = array();
		
		if ( ! is_wp_error( $features_terms ) && ! empty( $features_terms ) ) {
			foreach ( $features_terms as $feature ) {
				$data['features'][] = array(
					//'id'   => $feature->term_id,
					'name' => $feature->name,
					//'slug' => $feature->slug,
				);
			}
		}

		// Informações do agente/vendedor
		$agent_type = isset( $trx_options['agent_type'] ) ? $trx_options['agent_type'] : 'agent';
		
		if ( $agent_type === 'agent' && isset( $trx_options['agent'] ) ) {
			$agent_id = $trx_options['agent'];
			$data['agent'] = array(
				'id'    => $agent_id,
				'name'  => get_the_title( $agent_id ),
				'email' => get_post_meta( $agent_id, 'trx_addons_options_email', true ),
				'phone' => get_post_meta( $agent_id, 'trx_addons_options_phone', true ),
			);
		} elseif ( $agent_type === 'owner' ) {
			$data['agent'] = array(
				'id'    => null,
				'name'  => isset( $trx_options['owner_name'] ) ? $trx_options['owner_name'] : get_post_meta( $car->ID, 'trx_addons_cars_owner', true ),
				'email' => isset( $trx_options['owner_email'] ) ? $trx_options['owner_email'] : get_post_meta( $car->ID, 'trx_addons_cars_owner_email', true ),
				'phone' => isset( $trx_options['owner_phone'] ) ? $trx_options['owner_phone'] : get_post_meta( $car->ID, 'trx_addons_cars_owner_phone', true ),
			);
		} else {
			$data['agent'] = array(
				'id'    => null,
				'name'  => '',
				'email' => '',
				'phone' => '',
			);
		}

		// Vídeo
		$data['video'] = array(
			'url'         => isset( $trx_options['video'] ) ? $trx_options['video'] : '',
			'description' => isset( $trx_options['video_description'] ) ? $trx_options['video_description'] : '',
		);

		// Anexos/Documentos
		$data['attachments'] = array(
			'files'       => isset( $trx_options['attachments'] ) ? $trx_options['attachments'] : '',
			'description' => isset( $trx_options['attachments_description'] ) ? $trx_options['attachments_description'] : '',
		);

		// Detalhes personalizados
		$data['custom_details'] = array();
		if ( isset( $trx_options['details_enable'] ) && $trx_options['details_enable'] == '1' && isset( $trx_options['details'] ) && is_array( $trx_options['details'] ) ) {
			foreach ( $trx_options['details'] as $detail ) {
				if ( ! empty( $detail['title'] ) && ! empty( $detail['value'] ) ) {
					$data['custom_details'][] = array(
						'title' => $detail['title'],
						'value' => $detail['value'],
					);
				}
			}
		}

		// Informações adicionais
		$data['additional_info'] = array(
			'views' => get_post_meta( $car->ID, 'trx_addons_post_views_count', true ),
			'likes' => get_post_meta( $car->ID, 'trx_addons_post_likes_count', true ),
		);

		return $data;
	}

	/**
	 * Helper para buscar meta value tentando múltiplos meta keys
	 */
	private function get_car_meta( $post_id, $keys ) {
		if ( ! is_array( $keys ) ) {
			$keys = array( $keys );
		}

		foreach ( $keys as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			if ( ! empty( $value ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Adiciona menu de administração
	 */
	public function add_admin_menu() {
		// Página principal de configurações
		add_options_page(
			__( 'Configurações da API Rest Carz', 'carztheme-api' ),
			__( 'API Rest Carz', 'carztheme-api' ),
			'manage_options',
			'carz-api-settings',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Registra as configurações do plugin
	 */
	public function register_settings() {
		register_setting( 'carz_api_settings', 'carz_api_custom_endpoint' );
		register_setting( 'carz_api_settings', 'carz_api_require_auth' );
		register_setting( 'carz_api_settings', 'carz_api_key' );
	}

	/**
	 * Renderiza a página de administração
	 */
	public function render_admin_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Configurações da API REST - Carros', 'carztheme-api' ); ?></h1>

			<div class="card" style="max-width: 800px; margin-top: 20px;">
				<h2><?php esc_html_e( 'Endpoints Disponíveis', 'carztheme-api' ); ?></h2>
				
				<h3><?php esc_html_e( 'API REST Padrão do WordPress:', 'carztheme-api' ); ?></h3>
				<p>
					<strong><?php esc_html_e( 'Todos os veículos:', 'carztheme-api' ); ?></strong><br>
					<code><?php echo esc_url( rest_url( 'carz-api/v1/vehicles' ) ); ?></code>
					<button type="button" class="button button-small" onclick="window.open('<?php echo esc_url( rest_url( 'carz-api/v1/vehicles' ) ); ?>', '_blank')"><?php esc_html_e( 'Testar', 'carztheme-api' ); ?></button>
				</p>
				<p>
					<strong><?php esc_html_e( 'Veículo específico:', 'carztheme-api' ); ?></strong><br>
					<code><?php echo esc_url( rest_url( 'carz-api/v1/vehicles/{id}' ) ); ?></code>
				</p>

				<?php
				$custom_endpoint = get_option( 'carz_api_custom_endpoint', '' );
				if ( ! empty( $custom_endpoint ) ) :
					?>
					<h3><?php esc_html_e( 'Endpoint Personalizado:', 'carztheme-api' ); ?></h3>
					<p>
						<strong><?php esc_html_e( 'Todos os veículos:', 'carztheme-api' ); ?></strong><br>
						<code><?php echo esc_url( home_url( '/' . trim( $custom_endpoint, '/' ) ) ); ?></code>
						<button type="button" class="button button-small" onclick="window.open('<?php echo esc_url( home_url( '/' . trim( $custom_endpoint, '/' ) ) ); ?>', '_blank')"><?php esc_html_e( 'Testar', 'carztheme-api' ); ?></button>
					</p>
					<p>
						<strong><?php esc_html_e( 'Veículo específico:', 'carztheme-api' ); ?></strong><br>
						<code><?php echo esc_url( home_url( '/' . trim( $custom_endpoint, '/' ) . '/{id}' ) ); ?></code>
					</p>
				<?php endif; ?>
			</div>

			<form method="post" action="options.php" id="carz-api-settings-form">
				<?php
				settings_fields( 'carz_api_settings' );
				?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="carz_api_custom_endpoint"><?php esc_html_e( 'Endpoint Personalizado', 'carztheme-api' ); ?></label>
						</th>
						<td>
							<input type="text" 
								   id="carz_api_custom_endpoint" 
								   name="carz_api_custom_endpoint" 
								   value="<?php echo esc_attr( get_option( 'carz_api_custom_endpoint', '' ) ); ?>" 
								   class="regular-text" 
								   placeholder="api/veiculos">
							<p class="description">
								<?php esc_html_e( 'Define um endpoint personalizado (ex: api/veiculos). Deixe em branco para usar apenas a API REST padrão do WordPress. Depois de salvar, clique em "Atualizar Permalinks" abaixo.', 'carztheme-api' ); ?>
							</p>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="carz_api_require_auth"><?php esc_html_e( 'Requer Autenticação', 'carztheme-api' ); ?></label>
						</th>
						<td>
							<label>
								<input type="checkbox" 
									   id="carz_api_require_auth" 
									   name="carz_api_require_auth" 
									   value="1" 
									   <?php checked( get_option( 'carz_api_require_auth', '0' ), '1' ); ?>>
								<?php esc_html_e( 'Requer API Key para acessar os endpoints', 'carztheme-api' ); ?>
							</label>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="carz_api_key"><?php esc_html_e( 'API Key', 'carztheme-api' ); ?></label>
						</th>
						<td>
							<input type="text" 
								   id="carz_api_key" 
								   name="carz_api_key" 
								   value="<?php echo esc_attr( get_option( 'carz_api_key', '' ) ); ?>" 
								   class="regular-text" 
								   placeholder="sua-api-key-secreta">
							<button type="button" class="button" id="carz-generate-api-key">
								<?php esc_html_e( 'Gerar API Key', 'carztheme-api' ); ?>
							</button>
							<p class="description">
								<?php esc_html_e( 'Use esta chave no header "X-API-Key" ou no parâmetro "api_key" da URL.', 'carztheme-api' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Salvar Configurações', 'carztheme-api' ) ); ?>
			</form>

			<hr>

			<h2><?php esc_html_e( 'Ações', 'carztheme-api' ); ?></h2>
			<p>
				<button type="button" class="button" id="carz-flush-rewrite">
					<?php esc_html_e( 'Atualizar Permalinks', 'carztheme-api' ); ?>
				</button>
				<span class="description"><?php esc_html_e( 'Clique aqui depois de alterar o endpoint personalizado.', 'carztheme-api' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * Renderiza a página de debug
	 */
	public function render_debug_page() {
		// Buscar o primeiro carro para debug
		$args = array(
			'post_type'      => $this->cars_post_type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		
		$cars = get_posts( $args );
		
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Debug - Meta Keys dos Carros', 'carztheme-api' ); ?></h1>
			
			<?php if ( empty( $cars ) ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'Nenhum carro encontrado. Publique pelo menos um carro para ver os meta keys.', 'carztheme-api' ); ?></p>
				</div>
			<?php else : 
				$car = $cars[0];
				$all_meta = get_post_meta( $car->ID );
				?>
				
				<div class="notice notice-info">
					<p>
						<strong><?php esc_html_e( 'Analisando:', 'carztheme-api' ); ?></strong> 
						<?php echo esc_html( $car->post_title ); ?> (ID: <?php echo esc_html( $car->ID ); ?>)
					</p>
				</div>
				
				<h2><?php esc_html_e( 'Todos os Meta Keys e Valores', 'carztheme-api' ); ?></h2>
				<p><?php esc_html_e( 'Use esta lista para identificar os meta keys corretos usados pelo TRX Addons:', 'carztheme-api' ); ?></p>
				
				<table class="wp-list-table widefat fixed striped" style="max-width: 100%;">
					<thead>
						<tr>
							<th style="width: 40%;"><?php esc_html_e( 'Meta Key', 'carztheme-api' ); ?></th>
							<th style="width: 60%;"><?php esc_html_e( 'Valor', 'carztheme-api' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						// Filtrar apenas meta keys relevantes (trx_addons)
						$relevant_meta = array();
						foreach ( $all_meta as $key => $values ) {
							if ( strpos( $key, 'trx_addons' ) === 0 || strpos( $key, '_trx_addons' ) === 0 ) {
								$relevant_meta[ $key ] = $values;
							}
						}
						
						// Ordenar alfabeticamente
						ksort( $relevant_meta );
						
						if ( empty( $relevant_meta ) ) {
							echo '<tr><td colspan="2">' . esc_html__( 'Nenhum meta key do TRX Addons encontrado.', 'carztheme-api' ) . '</td></tr>';
						} else {
							foreach ( $relevant_meta as $key => $values ) {
								$value = $values[0];
								
								// Formatar valor para exibição
								if ( is_array( $value ) || is_object( $value ) ) {
									$display_value = '<pre style="max-height: 100px; overflow: auto; font-size: 11px;">' . esc_html( print_r( $value, true ) ) . '</pre>';
								} elseif ( is_serialized( $value ) ) {
									$unserialized = maybe_unserialize( $value );
									$display_value = '<pre style="max-height: 100px; overflow: auto; font-size: 11px;">' . esc_html( print_r( $unserialized, true ) ) . '</pre>';
								} else {
									$display_value = esc_html( $value );
									if ( strlen( $display_value ) > 200 ) {
										$display_value = substr( $display_value, 0, 200 ) . '...';
									}
								}
								
								// Destacar meta keys com valores não vazios
								$key_class = ! empty( $value ) ? 'style="font-weight: bold; color: #2271b1;"' : '';
								
								echo '<tr>';
								echo '<td ' . $key_class . '><code>' . esc_html( $key ) . '</code></td>';
								echo '<td>' . $display_value . '</td>';
								echo '</tr>';
							}
						}
						?>
					</tbody>
				</table>
				
				<hr style="margin: 30px 0;">
				
				<h2><?php esc_html_e( 'JSON Retornado pela API', 'carztheme-api' ); ?></h2>
				<p><?php esc_html_e( 'Esta é a resposta atual da API para este veículo:', 'carztheme-api' ); ?></p>
				
				<pre style="background: #f5f5f5; padding: 15px; overflow-x: auto; max-height: 500px; border: 1px solid #ddd;"><?php 
					echo esc_html( json_encode( $this->get_car_data( $car->ID ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); 
				?></pre>
				
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Adiciona coluna na lista de carros
	 */
	public function add_sync_column( $columns ) {
		$columns['api_status'] = __( 'Status API', 'carztheme-api' );
		return $columns;
	}

	/**
	 * Mostra o conteúdo da coluna de status
	 */
	public function show_sync_column_content( $column, $post_id ) {
		if ( $column === 'api_status' ) {
			echo '<span style="color: #46b450; font-weight: bold;">✓ ' . esc_html__( 'Disponível', 'carztheme-api' ) . '</span>';
		}
	}

	/**
	 * Mostra avisos no admin
	 */
	public function show_admin_notices() {
		// Nada a exibir no momento
	}

	/**
	 * Enfileira scripts do admin
	 */
	public function enqueue_admin_scripts( $hook ) {
		// Só carregar na página de configurações
		if ( strpos( $hook, 'carz-api-settings' ) === false ) {
			return;
		}

		wp_enqueue_script(
			'carz-api-admin',
			CARZ_API_PLUGIN_URL . 'admin.js',
			array( 'jquery' ),
			CARZ_API_VERSION,
			true
		);

		wp_localize_script( 'carz-api-admin', 'carzApiAdmin', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'carz_api_admin' ),
			'strings'  => array(
				'generating'      => __( 'Gerando...', 'carztheme-api' ),
				'generate_key'    => __( 'Gerar API Key', 'carztheme-api' ),
				'key_generated'   => __( 'API Key gerada com sucesso!', 'carztheme-api' ),
				'error'           => __( 'Erro ao processar a requisição.', 'carztheme-api' ),
				'flushing'        => __( 'Atualizando...', 'carztheme-api' ),
				'flush_rewrite'   => __( 'Atualizar Permalinks', 'carztheme-api' ),
				'flushed_success' => __( 'Permalinks atualizados com sucesso!', 'carztheme-api' ),
			),
		) );
	}

	/**
	 * AJAX: Gerar API Key
	 */
	public function ajax_generate_api_key() {
		check_ajax_referer( 'carz_api_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permissão negada.', 'carztheme-api' ) ) );
		}

		// Gerar uma API Key aleatória e segura
		$api_key = 'carz_' . bin2hex( random_bytes( 32 ) );
		update_option( 'carz_api_key', $api_key );

		wp_send_json_success( array( 
			'api_key' => $api_key,
			'message' => __( 'API Key gerada com sucesso!', 'carztheme-api' ),
		) );
	}

	/**
	 * AJAX: Testar endpoint
	 */
	public function ajax_test_endpoint() {
		check_ajax_referer( 'carz_api_admin', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permissão negada.', 'carztheme-api' ) ) );
		}

		// Flush rewrite rules
		flush_rewrite_rules();

		wp_send_json_success( array( 
			'message' => __( 'Permalinks atualizados com sucesso!', 'carztheme-api' ),
		) );
	}
}

// Inicializar o plugin
function carz_rest_api_provider_init() {
	return Carz_REST_API_Provider::get_instance();
}
add_action( 'plugins_loaded', 'carz_rest_api_provider_init' );
