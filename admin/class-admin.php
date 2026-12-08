<?php
/**
 * Admin screens, assets and form handlers.
 *
 * @package WPDesigner\LeadManager
 */

namespace WPDesigner\LeadManager\Admin;

use WPDesigner\LeadManager\Csv_Export;
use WPDesigner\LeadManager\Database;
use WPDesigner\LeadManager\Followups;
use WPDesigner\LeadManager\Leads;
use WPDesigner\LeadManager\Notifications;
use WPDesigner\LeadManager\Security;
use WPDesigner\LeadManager\Settings;
use WPDesigner\LeadManager\Stats;

defined( 'ABSPATH' ) || exit;

/**
 * Admin controller.
 */
class Admin {

	/**
	 * Hook suffixes of plugin pages (assets load only there).
	 *
	 * @var string[]
	 */
	private array $hooks = array();

	/**
	 * Hooks.
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_wdlm_save_lead', array( $this, 'handle_save_lead' ) );
		add_action( 'admin_post_wdlm_lead_action', array( $this, 'handle_lead_action' ) );
		add_action( 'admin_post_wdlm_bulk', array( $this, 'handle_bulk' ) );
		add_action( 'admin_post_wdlm_test_email', array( $this, 'handle_test_email' ) );
		add_filter( 'plugin_action_links_' . WDLM_BASENAME, array( $this, 'action_links' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Plugin pages.
	 *
	 * @return array<string,array{title:string, menu:string, cap:string, icon:string}>
	 */
	public static function pages(): array {
		return array(
			'wdlm-dashboard' => array(
				'title' => __( 'Dashboard', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'Dashboard', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_MANAGE,
				'icon'  => 'dashboard',
			),
			'wdlm-leads'     => array(
				'title' => __( 'All Leads', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'All Leads', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_MANAGE,
				'icon'  => 'groups',
			),
			'wdlm-add-lead'  => array(
				'title' => __( 'Add New Lead', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'Add New Lead', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_MANAGE,
				'icon'  => 'plus-alt2',
			),
			'wdlm-followups' => array(
				'title' => __( 'Follow-ups', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'Follow-ups', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_MANAGE,
				'icon'  => 'calendar-alt',
			),
			'wdlm-reports'   => array(
				'title' => __( 'Reports', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'Reports', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_MANAGE,
				'icon'  => 'chart-bar',
			),
			'wdlm-settings'  => array(
				'title' => __( 'Settings', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'Settings', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_SETTINGS,
				'icon'  => 'admin-generic',
			),
			'wdlm-help'      => array(
				'title' => __( 'Help', 'wpdesigner-lead-manager' ),
				'menu'  => __( 'Help', 'wpdesigner-lead-manager' ),
				'cap'   => Security::CAP_MANAGE,
				'icon'  => 'editor-help',
			),
		);
	}

	/**
	 * Register menus.
	 */
	public function menu(): void {
		$new   = $this->new_count();
		$badge = $new ? ' <span class="awaiting-mod count-' . (int) $new . '"><span class="pending-count">' . (int) $new . '</span></span>' : '';

		$this->hooks[] = add_menu_page(
			__( 'Lead Manager', 'wpdesigner-lead-manager' ),
			__( 'Lead Manager', 'wpdesigner-lead-manager' ) . $badge,
			Security::CAP_MANAGE,
			'wdlm-dashboard',
			array( $this, 'render' ),
			'dashicons-groups',
			26
		);
		foreach ( self::pages() as $slug => $page ) {
			$this->hooks[] = add_submenu_page( 'wdlm-dashboard', $page['title'] . ' ‹ ' . __( 'Lead Manager', 'wpdesigner-lead-manager' ), $page['menu'], $page['cap'], $slug, array( $this, 'render' ) );
		}
	}

	/**
	 * Count of new, active leads for the menu badge.
	 */
	private function new_count(): int {
		global $wpdb;
		if ( ! current_user_can( Security::CAP_MANAGE ) ) {
			return 0;
		}
		$t = Database::table( 'leads' );
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'new' AND is_archived = 0" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Whether the current screen is a plugin page.
	 *
	 * @param string $hook Hook suffix.
	 */
	private function is_plugin_page( string $hook ): bool {
		return in_array( $hook, $this->hooks, true );
	}

	/**
	 * Add a scoping class to <body> on plugin pages.
	 *
	 * @param string $classes Classes.
	 */
	public function body_class( $classes ) {
		$screen = get_current_screen();
		if ( $screen && $this->is_plugin_page( (string) $screen->id ) ) {
			$classes .= ' wdlm-admin-page';
		}
		return $classes;
	}

	/**
	 * Enqueue assets on plugin pages only.
	 *
	 * @param string $hook Hook suffix.
	 */
	public function assets( $hook ): void {
		if ( ! $this->is_plugin_page( (string) $hook ) ) {
			return;
		}
		wp_enqueue_style( 'wdlm-admin', WDLM_URL . 'admin/assets/css/admin.css', array(), WDLM_VERSION );
		wp_enqueue_script( 'wdlm-charts', WDLM_URL . 'admin/assets/js/charts.js', array(), WDLM_VERSION, true );
		wp_enqueue_script( 'wdlm-admin', WDLM_URL . 'admin/assets/js/admin.js', array( 'wdlm-charts' ), WDLM_VERSION, true );
		if ( str_contains( (string) $hook, 'wdlm-settings' ) ) {
			wp_enqueue_style( 'wdlm-form' );
			wp_enqueue_script( 'wdlm-settings', WDLM_URL . 'admin/assets/js/settings.js', array(), WDLM_VERSION, true );
			wp_localize_script(
				'wdlm-settings',
				'wdlmSettings',
				array(
					'i18n' => array(
						/* translators: 1: field label, 2: new position number. */
						'moved'         => __( '%1$s moved to position %2$s.', 'wpdesigner-lead-manager' ),
						/* translators: %s: field label. */
						'removed'       => __( '%s removed. Save settings to apply.', 'wpdesigner-lead-manager' ),
						'added'         => __( 'New field added at the end of the list.', 'wpdesigner-lead-manager' ),
						/* translators: %s: field label. */
						'confirmRemove' => __( 'Remove the field "%s" from the form? Answers already saved with leads are kept.', 'wpdesigner-lead-manager' ),
						/* translators: %s: list of color pairs. */
						'lowContrast'   => __( 'Low contrast, may be hard to read: %s. Aim for darker text on light backgrounds (or the reverse).', 'wpdesigner-lead-manager' ),
						'pairLabels'    => __( 'labels on form background', 'wpdesigner-lead-manager' ),
						'pairInputs'    => __( 'input text', 'wpdesigner-lead-manager' ),
						'pairButton'    => __( 'button text', 'wpdesigner-lead-manager' ),
						'pairHover'     => __( 'button hover text', 'wpdesigner-lead-manager' ),
					),
				)
			);
		}
		wp_localize_script(
			'wdlm-admin',
			'wdlmAdmin',
			array(
				'root'       => esc_url_raw( rest_url( 'wdlm/v1/' ) ),
				'nonce'      => wp_create_nonce( 'wp_rest' ),
				'leadsUrl'   => admin_url( 'admin.php?page=wdlm-leads' ),
				'statuses'   => Leads::statuses(),
				'priorities' => Leads::priorities(),
				'canDelete'  => current_user_can( Security::CAP_DELETE ),
				'i18n'       => array(
					'saved'          => __( 'Saved.', 'wpdesigner-lead-manager' ),
					'error'          => __( 'Something went wrong. Please try again.', 'wpdesigner-lead-manager' ),
					'confirmDelete'  => __( 'Permanently delete this lead, including its notes, activities and follow-ups? This cannot be undone.', 'wpdesigner-lead-manager' ),
					'confirmNote'    => __( 'Delete this note?', 'wpdesigner-lead-manager' ),
					'confirmCancel'  => __( 'Cancel this follow-up?', 'wpdesigner-lead-manager' ),
					'confirmBulk'    => __( 'Apply this action to the selected leads?', 'wpdesigner-lead-manager' ),
					'confirmBulkDel' => __( 'Permanently delete the selected leads? This cannot be undone.', 'wpdesigner-lead-manager' ),
					'noSelection'    => __( 'Please select at least one lead.', 'wpdesigner-lead-manager' ),
					'noAction'       => __( 'Please choose a bulk action.', 'wpdesigner-lead-manager' ),
					'noNotes'        => __( 'No internal notes yet.', 'wpdesigner-lead-manager' ),
					'noActivity'     => __( 'No activity recorded yet.', 'wpdesigner-lead-manager' ),
					'noFollowups'    => __( 'No follow-ups scheduled.', 'wpdesigner-lead-manager' ),
					'complete'       => __( 'Complete', 'wpdesigner-lead-manager' ),
					'cancel'         => __( 'Cancel', 'wpdesigner-lead-manager' ),
					'reopen'         => __( 'Reopen', 'wpdesigner-lead-manager' ),
					'delete'         => __( 'Delete', 'wpdesigner-lead-manager' ),
					'overdue'        => __( 'Overdue', 'wpdesigner-lead-manager' ),
					'assignedTo'     => __( 'Assigned to', 'wpdesigner-lead-manager' ),
					'by'             => __( 'by', 'wpdesigner-lead-manager' ),
					'noData'         => __( 'No data for this period yet.', 'wpdesigner-lead-manager' ),
					'leads'          => __( 'Leads', 'wpdesigner-lead-manager' ),
					'searching'      => __( 'Searching…', 'wpdesigner-lead-manager' ),
					'noResults'      => __( 'No matching leads.', 'wpdesigner-lead-manager' ),
					'pending'        => __( 'Pending', 'wpdesigner-lead-manager' ),
					'completed'      => __( 'Completed', 'wpdesigner-lead-manager' ),
					'cancelled'      => __( 'Cancelled', 'wpdesigner-lead-manager' ),
					'reminded'       => __( 'Reminder sent', 'wpdesigner-lead-manager' ),
				),
			)
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wdlm-dashboard' ) ) . '">' . esc_html__( 'Dashboard', 'wpdesigner-lead-manager' ) . '</a>' );
		if ( current_user_can( Security::CAP_SETTINGS ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wdlm-settings' ) ) . '">' . esc_html__( 'Settings', 'wpdesigner-lead-manager' ) . '</a>' );
		}
		return $links;
	}

	/**
	 * Route the current page to its view.
	 */
	public function render(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only routing.
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'wdlm-dashboard';
		$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$lead_id = isset( $_GET['lead_id'] ) ? absint( $_GET['lead_id'] ) : 0;
		// phpcs:enable
		$pages = self::pages();
		if ( ! isset( $pages[ $page ] ) || ! current_user_can( $pages[ $page ]['cap'] ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
		}

		$view = match ( $page ) {
			'wdlm-leads'     => in_array( $action, array( 'view', 'edit' ), true ) && $lead_id ? ( 'edit' === $action ? 'add-lead' : 'lead-details' ) : 'leads',
			'wdlm-add-lead'  => 'add-lead',
			'wdlm-followups' => 'followups',
			'wdlm-reports'   => 'reports',
			'wdlm-settings'  => 'settings',
			'wdlm-help'      => 'help',
			default          => 'dashboard',
		};

		$lead = null;
		if ( in_array( $view, array( 'lead-details', 'add-lead' ), true ) && $lead_id ) {
			$lead = Leads::get( $lead_id );
			if ( ! $lead ) {
				wp_die(
					esc_html__( 'Lead not found.', 'wpdesigner-lead-manager' ),
					'',
					array(
						'response'  => 404,
						'back_link' => true,
					)
				);
			}
		}

		$active = 'lead-details' === $view || ( 'add-lead' === $view && $lead ) ? 'wdlm-leads' : $page;
		$this->layout_start( $active );
		$this->notices();
		include WDLM_PATH . 'admin/views/' . $view . '.php';
		$this->layout_end();
	}

	/**
	 * Open the app shell with the internal navy sidebar.
	 *
	 * @param string $active Active slug.
	 */
	private function layout_start( string $active ): void {
		?>
		<div class="wrap wdlm-app">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Lead Manager', 'wpdesigner-lead-manager' ); ?></h1>
			<hr class="wp-header-end">
			<div class="wdlm-shell">
				<aside class="wdlm-sidebar" id="wdlm-sidebar" aria-label="<?php esc_attr_e( 'Lead Manager navigation', 'wpdesigner-lead-manager' ); ?>">
					<div class="wdlm-brand">
						<span class="wdlm-brand-mark" aria-hidden="true">W</span>
						<span class="wdlm-brand-text"><?php echo esc_html( (string) Settings::get( 'business_name', '' ) ); ?><small><?php esc_html_e( 'Lead Manager', 'wpdesigner-lead-manager' ); ?></small></span>
						<button type="button" class="wdlm-sidebar-close" data-wdlm-drawer-close aria-label="<?php esc_attr_e( 'Close navigation', 'wpdesigner-lead-manager' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
					</div>
					<nav>
						<ul>
							<?php foreach ( self::pages() as $slug => $page ) : ?>
								<?php
								if ( ! current_user_can( $page['cap'] ) ) {
									continue;
								}
								?>
								<li>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>" class="<?php echo $slug === $active ? 'is-active' : ''; ?>" <?php echo $slug === $active ? 'aria-current="page"' : ''; ?>>
										<span class="dashicons dashicons-<?php echo esc_attr( $page['icon'] ); ?>" aria-hidden="true"></span>
										<span class="wdlm-nav-label"><?php echo esc_html( $page['menu'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</nav>
					<button type="button" class="wdlm-collapse" data-wdlm-collapse aria-label="<?php esc_attr_e( 'Collapse sidebar', 'wpdesigner-lead-manager' ); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span></button>
				</aside>
				<div class="wdlm-backdrop" data-wdlm-drawer-close hidden></div>
				<main class="wdlm-main">
					<div class="wdlm-mobilebar">
						<button type="button" class="wdlm-btn wdlm-btn-ghost" data-wdlm-drawer-open aria-controls="wdlm-sidebar" aria-expanded="false"><span class="dashicons dashicons-menu" aria-hidden="true"></span> <?php esc_html_e( 'Menu', 'wpdesigner-lead-manager' ); ?></button>
					</div>
		<?php
	}

	/**
	 * Close the app shell.
	 */
	private function layout_end(): void {
		?>
				</main>
			</div>
			<div class="wdlm-toast" role="status" aria-live="polite" hidden></div>
		</div>
		<?php
	}

	/**
	 * Notices from redirect codes (only predefined messages are shown).
	 */
	private function notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$code     = isset( $_GET['wdlm_notice'] ) ? sanitize_key( wp_unslash( $_GET['wdlm_notice'] ) ) : '';
		$messages = array(
			'created'     => array( 'success', __( 'Lead created.', 'wpdesigner-lead-manager' ) ),
			'updated'     => array( 'success', __( 'Lead updated.', 'wpdesigner-lead-manager' ) ),
			'deleted'     => array( 'success', __( 'Lead deleted.', 'wpdesigner-lead-manager' ) ),
			'archived'    => array( 'success', __( 'Lead archived.', 'wpdesigner-lead-manager' ) ),
			'restored'    => array( 'success', __( 'Lead restored.', 'wpdesigner-lead-manager' ) ),
			'bulk_done'   => array( 'success', __( 'Bulk action applied.', 'wpdesigner-lead-manager' ) ),
			'error'       => array( 'error', __( 'The action could not be completed.', 'wpdesigner-lead-manager' ) ),
			'test_sent'   => array( 'success', __( 'Test email handed to the mail system. Check the inbox (and spam folder) of the notification address.', 'wpdesigner-lead-manager' ) ),
			'test_failed' => array( 'error', __( 'The test email could not be sent. See Help → Email troubleshooting.', 'wpdesigner-lead-manager' ) ),
		);
		if ( isset( $messages[ $code ] ) ) {
			printf( '<div class="wdlm-alert wdlm-alert-%1$s" role="status">%2$s</div>', esc_attr( $messages[ $code ][0] ), esc_html( $messages[ $code ][1] ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['settings-updated'] ) && 'wdlm-settings' === sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ) ) {
			printf( '<div class="wdlm-alert wdlm-alert-success" role="status">%s</div>', esc_html__( 'Settings saved.', 'wpdesigner-lead-manager' ) );
		}
	}

	/**
	 * Redirect helper.
	 *
	 * @param string $url    URL.
	 * @param string $notice Notice code.
	 */
	private function redirect( string $url, string $notice ): void {
		wp_safe_redirect( add_query_arg( 'wdlm_notice', $notice, $url ) );
		exit;
	}

	/**
	 * Create/update lead from the admin form.
	 */
	public function handle_save_lead(): void {
		if ( ! current_user_can( Security::CAP_MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to manage leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wdlm_save_lead', 'wdlm_nonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$post    = wp_unslash( $_POST );
		$lead_id = isset( $post['lead_id'] ) ? absint( $post['lead_id'] ) : 0;
		$fields  = array( 'name', 'email', 'phone', 'business_name', 'service', 'budget', 'description', 'source', 'status', 'priority', 'assigned_to' );
		$data    = array();
		foreach ( $fields as $f ) {
			$data[ $f ] = isset( $post[ $f ] ) && is_scalar( $post[ $f ] ) ? (string) $post[ $f ] : '';
		}
		$data['consent'] = empty( $post['consent'] ) ? 0 : 1;

		if ( $lead_id ) {
			if ( ! Leads::exists( $lead_id ) ) {
				wp_die( esc_html__( 'Lead not found.', 'wpdesigner-lead-manager' ), '', array( 'response' => 404 ) );
			}
			$result = Leads::update( $lead_id, $data );
		} else {
			$result = Leads::create( $data );
		}

		if ( is_wp_error( $result ) ) {
			// Keep entered values for one redisplay (per-user, short-lived).
			set_transient(
				'wdlm_form_errors_' . get_current_user_id(),
				array(
					'errors' => $result->get_error_messages(),
					'data'   => $data,
				),
				120
			);
			$back = $lead_id ? admin_url( 'admin.php?page=wdlm-leads&action=edit&lead_id=' . $lead_id ) : admin_url( 'admin.php?page=wdlm-add-lead' );
			$this->redirect( $back, 'invalid' );
		}

		$id = $lead_id ?: (int) $result;
		$this->redirect( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . $id ), $lead_id ? 'updated' : 'created' );
	}

	/**
	 * Single-lead actions: delete, archive, restore (non-JS fallback).
	 */
	public function handle_lead_action(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- verified below.
		$lead_id = isset( $_REQUEST['lead_id'] ) ? absint( $_REQUEST['lead_id'] ) : 0;
		$do      = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
		// phpcs:enable
		if ( ! current_user_can( Security::CAP_MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to manage leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wdlm_lead_action_' . $lead_id );

		$list = admin_url( 'admin.php?page=wdlm-leads' );
		switch ( $do ) {
			case 'delete':
				if ( ! current_user_can( Security::CAP_DELETE ) ) {
					wp_die( esc_html__( 'You are not allowed to delete leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
				}
				$this->redirect( $list, Leads::delete( $lead_id ) ? 'deleted' : 'error' );
				break;
			case 'archive':
			case 'restore':
				$r = Leads::set_archived( $lead_id, 'archive' === $do );
				$this->redirect( admin_url( 'admin.php?page=wdlm-leads&action=view&lead_id=' . $lead_id ), is_wp_error( $r ) ? 'error' : ( 'archive' === $do ? 'archived' : 'restored' ) );
				break;
			default:
				$this->redirect( $list, 'error' );
		}
	}

	/**
	 * Bulk actions from the leads table.
	 */
	public function handle_bulk(): void {
		if ( ! current_user_can( Security::CAP_MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to manage leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wdlm_bulk', 'wdlm_bulk_nonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above.
		$post   = wp_unslash( $_POST );
		$ids    = isset( $post['ids'] ) ? array_values( array_filter( array_map( 'absint', (array) $post['ids'] ) ) ) : array();
		$action = isset( $post['bulk_action'] ) ? sanitize_text_field( (string) $post['bulk_action'] ) : '';
		$back   = wp_get_referer() ?: admin_url( 'admin.php?page=wdlm-leads' );
		$back   = remove_query_arg( 'wdlm_notice', $back );

		if ( ! $ids || '' === $action ) {
			$this->redirect( $back, 'error' );
		}

		if ( 'export' === $action ) {
			if ( ! current_user_can( Security::CAP_EXPORT ) ) {
				wp_die( esc_html__( 'You are not allowed to export leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
			}
			( new Csv_Export() )->stream(
				array(
					'ids'  => $ids,
					'view' => 'all',
				)
			);
			exit;
		}

		foreach ( $ids as $id ) {
			if ( 'delete' === $action ) {
				if ( ! current_user_can( Security::CAP_DELETE ) ) {
					wp_die( esc_html__( 'You are not allowed to delete leads.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
				}
				Leads::delete( $id );
			} elseif ( 'archive' === $action || 'restore' === $action ) {
				Leads::set_archived( $id, 'archive' === $action );
			} elseif ( str_starts_with( $action, 'status:' ) ) {
				Leads::update( $id, array( 'status' => substr( $action, 7 ) ) );
			} elseif ( str_starts_with( $action, 'priority:' ) ) {
				Leads::update( $id, array( 'priority' => substr( $action, 9 ) ) );
			}
		}
		$this->redirect( $back, 'bulk_done' );
	}

	/**
	 * Send a sample notification to verify mail delivery.
	 */
	public function handle_test_email(): void {
		if ( ! current_user_can( Security::CAP_SETTINGS ) ) {
			wp_die( esc_html__( 'You are not allowed to manage settings.', 'wpdesigner-lead-manager' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'wdlm_test_email', 'wdlm_test_nonce' );
		$sample = array(
			'id'            => 0,
			'name'          => __( 'Test Customer', 'wpdesigner-lead-manager' ),
			'email'         => (string) Settings::get( 'admin_email', get_option( 'admin_email' ) ),
			'phone'         => '+91 00000 00000',
			'business_name' => __( 'Sample Business', 'wpdesigner-lead-manager' ),
			'service'       => __( 'Website Design', 'wpdesigner-lead-manager' ),
			'budget'        => '—',
			'description'   => __( 'This is a test email sent from the Lead Manager settings screen.', 'wpdesigner-lead-manager' ),
		);
		$ok     = Notifications::send_admin_notification( $sample );
		$this->redirect( admin_url( 'admin.php?page=wdlm-settings&tab=notifications' ), $ok ? 'test_sent' : 'test_failed' );
	}

	/*
	 * View helpers (used by the templates in admin/views).
	 */

	/**
	 * Status badge HTML.
	 *
	 * @param string $status Status key.
	 */
	public static function status_badge( string $status ): string {
		return '<span class="wdlm-badge wdlm-status-' . esc_attr( $status ) . '">' . esc_html( Leads::label( 'status', $status ) ) . '</span>';
	}

	/**
	 * Priority badge HTML.
	 *
	 * @param string $priority Priority key.
	 */
	public static function priority_badge( string $priority ): string {
		return '<span class="wdlm-badge wdlm-priority-' . esc_attr( $priority ) . '">' . esc_html( Leads::label( 'priority', $priority ) ) . '</span>';
	}

	/**
	 * <option> list helper.
	 *
	 * @param array<string,string> $options  Options.
	 * @param string               $selected Selected value.
	 */
	public static function options( array $options, string $selected ): string {
		$html = '';
		foreach ( $options as $value => $label ) {
			$html .= '<option value="' . esc_attr( (string) $value ) . '"' . selected( (string) $value, $selected, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html;
	}

	/**
	 * Assignable user options.
	 *
	 * @return array<string,string>
	 */
	public static function user_options(): array {
		$out = array( '0' => __( 'Unassigned', 'wpdesigner-lead-manager' ) );
		foreach ( Security::assignable_users() as $u ) {
			$out[ (string) $u->ID ] = $u->display_name;
		}
		return $out;
	}

	/**
	 * Inline JSON for views (safe inside <script>).
	 *
	 * @param mixed $data Data.
	 */
	public static function json( $data ): string {
		return (string) wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
	}

	/**
	 * Page header helper.
	 *
	 * @param string $title    Title.
	 * @param string $subtitle Subtitle.
	 * @param string $actions  Safe HTML for action buttons.
	 */
	public static function header( string $title, string $subtitle = '', string $actions = '' ): void {
		echo '<header class="wdlm-page-header"><div><h2 class="wdlm-title">' . esc_html( $title ) . '</h2>';
		if ( $subtitle ) {
			echo '<p class="wdlm-subtitle">' . esc_html( $subtitle ) . '</p>';
		}
		echo '</div>';
		if ( $actions ) {
			echo '<div class="wdlm-header-actions">' . $actions . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts by callers.
		}
		echo '</header>';
	}

	/**
	 * Pagination links.
	 *
	 * @param int    $page  Current page.
	 * @param int    $pages Total pages.
	 * @param string $base  Base URL.
	 */
	public static function pagination( int $page, int $pages, string $base ): string {
		if ( $pages <= 1 ) {
			return '';
		}
		$links = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( 'paged', '%#%', $base ) ),
				'format'    => '',
				'current'   => $page,
				'total'     => $pages,
				'type'      => 'array',
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
		return '<nav class="wdlm-pagination" aria-label="' . esc_attr__( 'Pagination', 'wpdesigner-lead-manager' ) . '">' . implode( '', (array) $links ) . '</nav>';
	}

	/**
	 * Stats for the dashboard/reports from request args.
	 *
	 * @return array<string,string>
	 */
	public static function range_from_request(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30d';
		$from  = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to    = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		// phpcs:enable
		return Stats::resolve_range( $range, $from, $to );
	}

	/**
	 * Follow-up counts helper for templates.
	 *
	 * @return array{upcoming:int, overdue:int}
	 */
	public static function followup_counts(): array {
		return Followups::counts();
	}
}
