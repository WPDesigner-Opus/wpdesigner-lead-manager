<?php
/**
 * REST API (namespace wdlm/v1) used by the admin interface.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * All routes require an authenticated user with the plugin capability.
 * Cookie-authenticated requests must carry a valid `wp_rest` nonce
 * (enforced by WordPress core).
 */
class Rest_Api {

	public const NS = 'wdlm/v1';

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		$id_arg = array(
			'id' => array(
				'type'              => 'integer',
				'required'          => true,
				'sanitize_callback' => 'absint',
				'validate_callback' => static fn( $v ) => is_numeric( $v ) && (int) $v > 0,
			),
		);

		register_rest_route(
			self::NS,
			'/leads',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_leads' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_lead' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/leads/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_lead' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_lead' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_lead' ),
					'permission_callback' => array( $this, 'can_delete' ),
					'args'                => $id_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/leads/(?P<id>\d+)/archive',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'archive_lead' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/leads/(?P<id>\d+)/notes',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_notes' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_note' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $id_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/notes/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_note' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/leads/(?P<id>\d+)/activities',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_activities' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/leads/(?P<id>\d+)/followups',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_lead_followups' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $id_arg,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_followup' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => $id_arg,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/followups/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_followup' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => $id_arg,
			)
		);
		register_rest_route(
			self::NS,
			'/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'stats' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	/**
	 * Permission: manage leads.
	 */
	public function can_manage(): bool|WP_Error {
		if ( current_user_can( Security::CAP_MANAGE ) ) {
			return true;
		}
		return new WP_Error( 'rest_forbidden', __( 'You are not allowed to manage leads.', 'wpdesigner-lead-manager' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Permission: delete leads.
	 */
	public function can_delete(): bool|WP_Error {
		if ( current_user_can( Security::CAP_MANAGE ) && current_user_can( Security::CAP_DELETE ) ) {
			return true;
		}
		return new WP_Error( 'rest_forbidden', __( 'You are not allowed to delete leads.', 'wpdesigner-lead-manager' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Lead representation for API consumers (internal fields such as the IP
	 * hash and submission hash are never returned).
	 *
	 * @param array<string,mixed> $lead Row.
	 * @return array<string,mixed>
	 */
	public static function present_lead( array $lead ): array {
		$user = (int) $lead['assigned_to'] ? get_userdata( (int) $lead['assigned_to'] ) : false;
		$out  = array(
			'id'             => (int) $lead['id'],
			'name'           => (string) $lead['name'],
			'email'          => (string) $lead['email'],
			'phone'          => (string) $lead['phone'],
			'business_name'  => (string) $lead['business_name'],
			'service'        => (string) $lead['service'],
			'budget'         => (string) $lead['budget'],
			'source'         => (string) $lead['source'],
			'source_label'   => Leads::label( 'source', (string) $lead['source'] ),
			'status'         => (string) $lead['status'],
			'status_label'   => Leads::label( 'status', (string) $lead['status'] ),
			'priority'       => (string) $lead['priority'],
			'priority_label' => Leads::label( 'priority', (string) $lead['priority'] ),
			'assigned_to'    => (int) $lead['assigned_to'],
			'assignee'       => $user ? $user->display_name : '',
			'consent'        => (bool) $lead['consent'],
			'is_archived'    => (bool) $lead['is_archived'],
			'created_at'     => Leads::format_date( $lead['created_at'] ),
			'updated_at'     => Leads::format_date( $lead['updated_at'] ),
			'url'            => admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . (int) $lead['id'] ),
		);
		if ( array_key_exists( 'description', $lead ) ) {
			$out['description'] = (string) $lead['description'];
		}
		return $out;
	}

	/**
	 * Map a WP_Error from the repository to a REST error with a status.
	 *
	 * @param WP_Error $error Error.
	 */
	private function error( WP_Error $error ): WP_Error {
		$data = $error->get_error_data();
		if ( ! is_array( $data ) || empty( $data['status'] ) ) {
			$error->add_data( array( 'status' => 400 ) );
		}
		return $error;
	}

	/**
	 * Load lead or 404.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string,mixed>|WP_Error
	 */
	private function lead_or_404( WP_REST_Request $request ) {
		$lead = Leads::get( (int) $request['id'] );
		return $lead ?: new WP_Error( 'not_found', __( 'Lead not found.', 'wpdesigner-lead-manager' ), array( 'status' => 404 ) );
	}

	/**
	 * GET /leads
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list_leads( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_query_params();
		$result = Leads::query( is_array( $params ) ? $params : array() );
		$resp   = new WP_REST_Response( array_map( array( __CLASS__, 'present_lead' ), $result['items'] ) );
		$resp->header( 'X-WP-Total', (string) $result['total'] );
		$resp->header( 'X-WP-TotalPages', (string) $result['pages'] );
		return $resp;
	}

	/**
	 * POST /leads (quick add)
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function create_lead( WP_REST_Request $request ) {
		$data = (array) $request->get_json_params() + (array) $request->get_body_params();
		$data = array_intersect_key( $data, array_flip( array( 'name', 'email', 'phone', 'business_name', 'service', 'budget', 'description', 'source', 'status', 'priority', 'assigned_to' ) ) );
		if ( empty( $data['source'] ) ) {
			$data['source'] = 'manual';
		}
		$id = Leads::create( $data );
		if ( is_wp_error( $id ) ) {
			return $this->error( $id );
		}
		return new WP_REST_Response( self::present_lead( Leads::get( $id ) ), 201 );
	}

	/**
	 * GET /leads/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_lead( WP_REST_Request $request ) {
		$lead = $this->lead_or_404( $request );
		return is_wp_error( $lead ) ? $lead : new WP_REST_Response( self::present_lead( $lead ) );
	}

	/**
	 * PATCH /leads/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function update_lead( WP_REST_Request $request ) {
		$lead = $this->lead_or_404( $request );
		if ( is_wp_error( $lead ) ) {
			return $lead;
		}
		$data   = (array) $request->get_json_params() + (array) $request->get_body_params();
		$result = Leads::update( (int) $lead['id'], $data );
		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}
		return new WP_REST_Response( self::present_lead( Leads::get( (int) $lead['id'] ) ) );
	}

	/**
	 * DELETE /leads/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function delete_lead( WP_REST_Request $request ) {
		$lead = $this->lead_or_404( $request );
		if ( is_wp_error( $lead ) ) {
			return $lead;
		}
		Leads::delete( (int) $lead['id'] );
		return new WP_REST_Response(
			array(
				'deleted' => true,
				'id'      => (int) $lead['id'],
			)
		);
	}

	/**
	 * POST /leads/{id}/archive  { archived: bool }
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function archive_lead( WP_REST_Request $request ) {
		$archive = rest_sanitize_boolean( $request->get_param( 'archived' ) ?? true );
		$result  = Leads::set_archived( (int) $request['id'], (bool) $archive );
		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}
		return new WP_REST_Response( self::present_lead( Leads::get( (int) $request['id'] ) ) );
	}

	/**
	 * GET /leads/{id}/notes
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list_notes( WP_REST_Request $request ) {
		$lead = $this->lead_or_404( $request );
		if ( is_wp_error( $lead ) ) {
			return $lead;
		}
		return new WP_REST_Response( array_map( array( Notes::class, 'present' ), Notes::for_lead( (int) $lead['id'] ) ) );
	}

	/**
	 * POST /leads/{id}/notes  { note }
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function add_note( WP_REST_Request $request ) {
		$id = Notes::add( (int) $request['id'], (string) $request->get_param( 'note' ) );
		if ( is_wp_error( $id ) ) {
			return $this->error( $id );
		}
		return new WP_REST_Response( Notes::present( Notes::get( $id ) ), 201 );
	}

	/**
	 * DELETE /notes/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function delete_note( WP_REST_Request $request ) {
		$result = Notes::delete( (int) $request['id'] );
		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}
		return new WP_REST_Response( array( 'deleted' => true ) );
	}

	/**
	 * GET /leads/{id}/activities
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list_activities( WP_REST_Request $request ) {
		$lead = $this->lead_or_404( $request );
		if ( is_wp_error( $lead ) ) {
			return $lead;
		}
		return new WP_REST_Response( array_map( array( Activities::class, 'present' ), Activities::for_lead( (int) $lead['id'] ) ) );
	}

	/**
	 * GET /leads/{id}/followups
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function list_lead_followups( WP_REST_Request $request ) {
		$lead = $this->lead_or_404( $request );
		if ( is_wp_error( $lead ) ) {
			return $lead;
		}
		$result = Followups::query(
			array(
				'view'     => 'all',
				'lead_id'  => (int) $lead['id'],
				'per_page' => 100,
			)
		);
		return new WP_REST_Response( array_map( array( Followups::class, 'present' ), $result['items'] ) );
	}

	/**
	 * POST /leads/{id}/followups  { due_at, description, assigned_to }
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function add_followup( WP_REST_Request $request ) {
		$id = Followups::create(
			(int) $request['id'],
			(string) $request->get_param( 'due_at' ),
			(string) $request->get_param( 'description' ),
			absint( $request->get_param( 'assigned_to' ) )
		);
		if ( is_wp_error( $id ) ) {
			return $this->error( $id );
		}
		return new WP_REST_Response( Followups::present( Followups::get( $id ) ), 201 );
	}

	/**
	 * PATCH /followups/{id}  { status, due_at, description, assigned_to }
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function update_followup( WP_REST_Request $request ) {
		$data   = array_filter(
			array(
				'status'      => $request->get_param( 'status' ),
				'due_at'      => $request->get_param( 'due_at' ),
				'description' => $request->get_param( 'description' ),
				'assigned_to' => $request->get_param( 'assigned_to' ),
			),
			static fn( $v ) => null !== $v
		);
		$result = Followups::update( (int) $request['id'], $data );
		if ( is_wp_error( $result ) ) {
			return $this->error( $result );
		}
		return new WP_REST_Response( Followups::present( Followups::get( (int) $request['id'] ) ) );
	}

	/**
	 * GET /stats?range=30d&from=&to=
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function stats( WP_REST_Request $request ): WP_REST_Response {
		$r = Stats::resolve_range(
			(string) $request->get_param( 'range' ),
			(string) $request->get_param( 'from' ),
			(string) $request->get_param( 'to' )
		);
		return new WP_REST_Response( Stats::dashboard( $r ) );
	}
}
